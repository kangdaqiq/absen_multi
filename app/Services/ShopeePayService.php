<?php

namespace App\Services;

use App\Models\School;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * ShopeePayService
 * 
 * Jembatan komunikasi antara Sistem Absensi Laravel dan QRIS Multi-Provider API Gateway
 * (mendukung GoPay/GoBiz sebagai provider default & ShopeePay Partner)
 * untuk verifikasi mutasi dan aktivasi QRIS secara real-time & otomatis.
 */
class ShopeePayService
{
    /**
     * Mendapatkan URL dasar QRIS API Gateway
     */
    public static function getGatewayUrl(): string
    {
        return rtrim(config('services.shopeepay.gateway_url') ?: 'http://127.0.0.1:3005', '/');
    }

    /**
     * Mendapatkan API Key untuk autentikasi ke Gateway
     */
    public static function getApiKey(): string
    {
        return (string) (config('services.shopeepay.api_key') ?: 'kunci-rahasia-anda-2026');
    }

    /**
     * Mendapatkan override provider QRIS dari Laravel (null = ikuti DEFAULT_PROVIDER di API Gateway)
     */
    public static function getDefaultProvider(): ?string
    {
        $raw = config('services.qris.provider');
        if (empty($raw)) {
            return null;
        }
        $normalized = strtolower(trim((string) $raw));
        return in_array($normalized, ['gopay', 'gobiz'], true) ? 'gopay' : 'shopeepay';
    }

    /**
     * Mendapatkan info gateway (termasuk default_provider & daftar provider aktif)
     */
    public static function getGatewayInfo(): ?array
    {
        try {
            $response = Http::timeout(4)->get(self::getGatewayUrl() . '/');
            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Throwable $e) {
            Log::warning('QRIS Gateway info check failed: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Generate Dynamic QRIS langsung dari API Gateway (POST /create-qris)
     * agar 100% sinkron dengan DEFAULT_PROVIDER & QRIS statis di server gateway.
     */
    public static function createDynamicQris(float|int $amount, ?string $provider = null): ?array
    {
        $targetAmount = (int) round($amount);
        if ($targetAmount <= 0) {
            return null;
        }

        $activeProvider = $provider ? strtolower(trim($provider)) : self::getDefaultProvider();
        $headers = [
            'X-API-Key'    => self::getApiKey(),
            'Content-Type' => 'application/json',
        ];
        $payload = [
            'amount' => $targetAmount,
        ];

        if ($activeProvider) {
            $headers['X-QRIS-Provider'] = $activeProvider;
            $payload['provider'] = $activeProvider;
        }

        try {
            $response = Http::withHeaders($headers)
                ->timeout(config('services.shopeepay.timeout', 10))
                ->post(self::getGatewayUrl() . '/create-qris', $payload);

            if ($response->successful()) {
                $data = $response->json('data');
                if (!empty($data['qris_code'])) {
                    return $data;
                }
            }

            Log::warning('QRIS Gateway createDynamicQris non-2xx or missing qris_code', [
                'provider' => $activeProvider ?? 'gateway-default',
                'status'   => $response->status(),
                'body'     => mb_substr($response->body(), 0, 500),
                'amount'   => $targetAmount,
            ]);
        } catch (\Throwable $e) {
            Log::warning('QRIS Gateway createDynamicQris error: ' . $e->getMessage(), [
                'provider' => $activeProvider ?? 'gateway-default',
                'amount'   => $targetAmount,
            ]);
        }

        return null;
    }

    /**
     * Mendapatkan GoPay Merchant ID opsional jika dikonfigurasi
     */
    public static function getGoPayMerchantId(): ?string
    {
        $id = config('services.shopeepay.gopay_merchant_id') ?: env('GOPAY_MERCHANT_ID');
        return !empty($id) ? trim((string) $id) : null;
    }

    /**
     * Cek apakah mode QRIS otomatis aktif
     */
    public static function isAutomaticMode(): bool
    {
        $mode = config('services.qris.mode', env('QRIS_MODE', 'automatic'));
        return strtolower((string)$mode) === 'automatic';
    }

    /**
     * Cek status koneksi dan kesehatan ShopeePay Gateway
     */
    public static function checkHealth(): bool
    {
        try {
            $response = Http::timeout(4)->get(self::getGatewayUrl() . '/api/health');
            return $response->successful() && ($response->json('success') === true);
        } catch (\Throwable $e) {
            Log::warning('ShopeePay Gateway health check failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Cek validitas token/sesi provider QRIS pada gateway (gopay | shopeepay | all | null=default gateway)
     */
    public static function checkTokenStatus(?string $provider = null): array
    {
        $activeProvider = $provider ?: self::getDefaultProvider();
        $query = $activeProvider ? ['provider' => $activeProvider] : [];

        try {
            $response = Http::withHeaders([
                'X-API-Key' => self::getApiKey(),
            ])->timeout(8)->get(self::getGatewayUrl() . '/token-status', $query);

            if ($response->successful()) {
                return $response->json('data') ?? ['token_status' => 'unknown'];
            }

            return ['token_status' => 'error', 'message' => 'HTTP ' . $response->status()];
        } catch (\Throwable $e) {
            return ['token_status' => 'unreachable', 'message' => $e->getMessage()];
        }
    }

    /**
     * Cek mutasi pembayaran masuk di QRIS Gateway (GoPay / ShopeePay) berdasarkan nominal dan waktu awal.
     *
     * @param float|int $amount Nominal yang dicari
     * @param int|\DateTimeInterface $startTime Waktu awal pencarian mutasi
     * @param string|null $trxId Identifier invoice/subscription untuk proteksi anti double-claim
     * @param string|null $provider Provider spesifik ('gopay' | 'shopeepay'), null = ikuti DEFAULT_PROVIDER gateway
     * @return array|null Mengembalikan data transaksi jika lunas, atau null jika belum ditemukan
     */
    public static function checkPayment(float|int $amount, int|\DateTimeInterface $startTime, ?string $trxId = null, ?string $provider = null): ?array
    {
        $startSeconds = ($startTime instanceof \DateTimeInterface)
            ? $startTime->getTimestamp()
            : (int) $startTime;

        $targetAmount = (int) round($amount);
        if ($targetAmount <= 0) {
            return null;
        }

        $activeProvider = $provider ? strtolower(trim($provider)) : self::getDefaultProvider();
        $headers = [
            'X-API-Key'    => self::getApiKey(),
            'Content-Type' => 'application/json',
        ];
        $payload = [
            'amount'    => $targetAmount,
            'startTime' => $startSeconds,
            'trx_id'    => $trxId,
        ];

        if ($activeProvider) {
            $headers['X-QRIS-Provider'] = $activeProvider;
            $payload['provider'] = $activeProvider;
        }
        if ((!$activeProvider || $activeProvider === 'gopay') && self::getGoPayMerchantId()) {
            $headers['X-GoPay-Merchant-Id'] = self::getGoPayMerchantId();
        }

        try {
            $response = Http::withHeaders($headers)
              ->timeout(config('services.shopeepay.timeout', 10))
              ->post(self::getGatewayUrl() . '/check-payment', $payload);

            if ($response->successful()) {
                $data = $response->json();
                if (!empty($data['paid']) && !empty($data['transaction'])) {
                    $tx = $data['transaction'];
                    if (empty($tx['provider'])) {
                        $tx['provider'] = $data['provider'] ?? ($activeProvider ?: 'qris');
                    }
                    return $tx;
                }
            } else {
                Log::warning('QRIS Gateway checkPayment non-2xx response', [
                    'provider'  => $activeProvider ?? 'gateway-default',
                    'status'    => $response->status(),
                    'body'      => mb_substr($response->body(), 0, 500),
                    'amount'    => $targetAmount,
                    'startTime' => $startSeconds,
                    'trx_id'    => $trxId,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('QRIS Gateway checkPayment error: ' . $e->getMessage(), [
                'provider'  => $activeProvider ?? 'gateway-default',
                'amount'    => $targetAmount,
                'startTime' => $startSeconds,
                'trx_id'    => $trxId,
            ]);
        }

        return null;
    }

    /**
     * Cek status pembayaran untuk subscription sekolah secara spesifik.
     * Jika ditemukan mutasi lunas di QRIS Gateway (GoPay / ShopeePay), otomatis aktivasi paket langganan.
     */
    public static function checkSubscription(Subscription $subscription, ?string $provider = null): ?array
    {
        if ($subscription->status === 'paid') {
            return [
                'already_paid' => true,
                'transactionId' => $subscription->payment_ref,
            ];
        }

        // Hitung waktu awal (15 menit sebelum tagihan dibuat, dibatasi maks 7 hari ke belakang)
        $minStart = now()->subDays(7);
        $baseCreated = $subscription->created_at
            ? $subscription->created_at->copy()->subMinutes(15)
            : now()->subHour();

        if ($baseCreated->lt($minStart)) {
            $baseCreated = $minStart;
        }

        $startTime = min($baseCreated->getTimestamp(), now()->getTimestamp());

        $scopeId = 'SUB-' . $subscription->id . ($subscription->unique_code ? '-' . $subscription->unique_code : '');

        $transaction = self::checkPayment($subscription->amount, $startTime, $scopeId, $provider);

        $txStatus = strtolower((string) ($transaction['status'] ?? ''));
        if ($transaction && in_array($txStatus, ['success', 'paid', 'completed'], true)) {
            self::processPaidSubscription($subscription, $transaction);
            return $transaction;
        }

        return null;
    }

    /**
     * Proses aktivasi langganan sekolah setelah pembayaran ShopeePay terverifikasi.
     */
    public static function processPaidSubscription(Subscription $subscription, array $transaction): bool
    {
        // Hindari proses ganda jika status sudah paid
        if ($subscription->status === 'paid') {
            return true;
        }

        return DB::transaction(function () use ($subscription, $transaction) {
            $lockedSubscription = Subscription::lockForUpdate()->find($subscription->id);
            if (!$lockedSubscription || $lockedSubscription->status === 'paid') {
                return true;
            }

            $school = School::lockForUpdate()->find($lockedSubscription->school_id);
            if (!$school) {
                return false;
            }

            $package = $lockedSubscription->package;
            $now = now();
            $currentExpired = $school->expired_at;
            $baseDate = ($currentExpired && $currentExpired->isFuture()) ? clone $currentExpired : $now;

            $newExpiredAt = $lockedSubscription->billing_cycle === 'yearly'
                ? (clone $baseDate)->addYear()
                : (clone $baseDate)->addMonth();

            $txProvider = strtolower((string) ($transaction['provider'] ?? self::getDefaultProvider() ?? 'qris'));
            $refPrefix = $txProvider === 'gopay' ? 'GOPAY-' : ($txProvider === 'shopeepay' ? 'SPAY-' : 'QRIS-');
            $refId = (string) ($transaction['transactionId'] ?? $transaction['orderSn'] ?? ($refPrefix . time()));

            // Update record subscription
            $lockedSubscription->update([
                'status'         => 'paid',
                'paid_at'        => $now,
                'expired_at'     => $newExpiredAt,
                'payment_method' => 'qris',
                'payment_ref'    => $refId,
            ]);

            $subscription->refresh();

            // Update batas kuota & masa aktif sekolah
            $updateSchool = [
                'expired_at' => $newExpiredAt,
                'is_active'  => true,
            ];

            if ($package) {
                $updateSchool['student_limit']        = $package->student_limit;
                $updateSchool['teacher_limit']        = $package->teacher_limit;
                $updateSchool['bot_user_limit']       = $package->bot_user_limit;
                $updateSchool['history_quota_months'] = $package->history_quota_months;
                $updateSchool['wa_enabled']           = $package->wa_enabled;
                if ($package->bot_enabled) {
                    $updateSchool['bot_enabled'] = true;
                }
            }

            $school->update($updateSchool);

            $providerLabel = strtoupper((string) ($transaction['provider'] ?? self::getDefaultProvider() ?? 'QRIS'));
            Log::info("QRIS ({$providerLabel}) Subscription activated for School #{$school->id} ({$school->name}) - Ref: {$refId} - Expired: {$newExpiredAt->format('Y-m-d')}");

            // Kirim notifikasi bukti bayar via WhatsApp ke Admin Sekolah
            try {
                app(SubscriptionNotificationService::class)->sendPaymentSuccessWhatsApp($subscription);
            } catch (\Throwable $e) {
                Log::error("Failed to send WhatsApp payment success notice for subscription #{$subscription->id}: " . $e->getMessage());
            }

            // Simpan riwayat log callback/transaksi lokal
            self::logTransactionToFile($subscription, $transaction);

            return true;
        });
    }

    /**
     * Menyimpan log transaksi pembayaran QRIS ke direktori log untuk arsip audit
     */
    protected static function logTransactionToFile(Subscription $subscription, array $transaction): void
    {
        try {
            $logDir = storage_path('logs/callback_qris/');
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0777, true);
            }

            $dateStr = now()->format('Y-m-d');
            $logFile = $logDir . "shopeepay_{$dateStr}.json";

            $logEntry = [
                'time'            => now()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                'subscription_id' => $subscription->id,
                'school_id'       => $subscription->school_id,
                'school_name'     => $subscription->school?->name,
                'amount'          => $subscription->amount,
                'transaction'     => $transaction,
            ];

            $logs = [];
            if (file_exists($logFile)) {
                $content = @file_get_contents($logFile);
                $logs = json_decode($content, true) ?: [];
            }

            $logs[] = $logEntry;
            if (count($logs) > 100) {
                $logs = array_slice($logs, -100);
            }

            @file_put_contents($logFile, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable $e) {
            Log::warning('Failed writing ShopeePay transaction log file: ' . $e->getMessage());
        }
    }
}
