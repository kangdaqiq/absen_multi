<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Services\ShopeePayService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckShopeeQrisPaymentsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'qris:check-shopee
                            {--hours=168 : Jam ke belakang untuk cek tagihan belum lunas (default 7 hari)}
                            {--provider= : Provider QRIS (gopay|shopeepay), default sesuai QRIS_PROVIDER di .env}
                            {--debug : Tampilkan diagnostik koneksi gateway & status sesi/token GoPay/ShopeePay}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cek mutasi pembayaran QRIS (GoPay/ShopeePay) secara otomatis untuk tagihan langganan sekolah yang berstatus unpaid';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $provider = $this->option('provider')
            ? strtolower(trim((string) $this->option('provider')))
            : ShopeePayService::getDefaultProvider();

        if ($this->option('debug')) {
            $this->line('=== Diagnostik QRIS Multi-Provider Gateway ===');
            $this->line('QRIS_MODE     : ' . config('services.qris.mode'));
            $this->line('QRIS_PROVIDER : ' . ($provider ?: 'auto (ikuti DEFAULT_PROVIDER di gateway)'));
            $this->line('Gateway URL   : ' . ShopeePayService::getGatewayUrl());
            $healthy = ShopeePayService::checkHealth();
            $this->line('Health Check  : ' . ($healthy ? 'OK (Online)' : 'GAGAL (Tidak dapat dijangkau)'));
            if ($healthy) {
                $gwInfo = ShopeePayService::getGatewayInfo();
                if (!empty($gwInfo['default_provider'])) {
                    $this->line('Gateway Default: ' . $gwInfo['default_provider']);
                }
                $allStatus = ShopeePayService::checkTokenStatus('all');
                if (isset($allStatus['gopay']) || isset($allStatus['shopeepay'])) {
                    $gp = $allStatus['gopay'] ?? [];
                    $sp = $allStatus['shopeepay'] ?? [];
                    $this->line('GoPay Status  : ' . ($gp['token_status'] ?? 'unknown') . ' (' . ($gp['message'] ?? '-') . ')');
                    $this->line('Shopee Status : ' . ($sp['token_status'] ?? 'unknown') . ' (' . ($sp['message'] ?? '-') . ')');
                } else {
                    $statusText = $allStatus['token_status'] ?? 'unknown';
                    $msgText = $allStatus['message'] ?? '-';
                    $this->line("Token Status  : {$statusText} ({$msgText})");
                }
            }
            $this->newLine();
        }

        if (!ShopeePayService::isAutomaticMode()) {
            $this->comment('Mode QRIS otomatis tidak aktif (QRIS_MODE=' . config('services.qris.mode') . '). Pengecekan dilewati.');
            return self::SUCCESS;
        }

        $hours = (int) $this->option('hours');
        $cutoff = now()->subHours($hours);
        $this->info("Memeriksa tagihan QRIS belum lunas dalam {$hours} jam terakhir...");

        $unpaidSubscriptions = Subscription::with(['school', 'package'])
            ->where('status', 'unpaid')
            ->where(function ($q) {
                $q->where('payment_method', 'qris')
                  ->orWhereNull('payment_method');
            })
            ->where(function ($q) use ($cutoff) {
                $q->where('created_at', '>=', $cutoff)
                  ->orWhere('updated_at', '>=', $cutoff);
            })
            ->get();

        if ($unpaidSubscriptions->isEmpty()) {
            $this->line('Tidak ada tagihan QRIS belum lunas yang perlu diverifikasi.');
            return self::SUCCESS;
        }

        $providerLabel = $provider ? strtoupper($provider) : 'GATEWAY DEFAULT';
        $this->line("Ditemukan {$unpaidSubscriptions->count()} tagihan belum lunas. Menghubungi QRIS Gateway ({$providerLabel})...");

        $paidCount = 0;
        foreach ($unpaidSubscriptions as $sub) {
            $schoolName = $sub->school?->name ?? 'Sekolah #' . $sub->school_id;
            $this->line("  -> Cek Tagihan #{$sub->id} | {$schoolName} | Rp " . number_format($sub->amount, 0, ',', '.'));

            try {
                $matched = ShopeePayService::checkSubscription($sub, $provider);
                $txStatus = strtolower((string) ($matched['status'] ?? ''));
                if ($matched && in_array($txStatus, ['success', 'paid', 'completed'], true)) {
                    $ref = $matched['transactionId'] ?? $matched['orderSn'] ?? 'OK';
                    $matchedProv = strtoupper((string) ($matched['provider'] ?? $providerLabel));
                    $this->info("     ✓ [LUNAS] Terverifikasi pembayaran {$matchedProv} (Ref: {$ref}). Langganan berhasil diaktifkan!");
                    $paidCount++;
                } else {
                    $this->comment("     - Belum ada mutasi masuk.");
                }
            } catch (\Throwable $e) {
                $this->error("     ✗ Error cek tagihan #{$sub->id}: " . $e->getMessage());
                Log::error("Error in qris:check-shopee for sub #{$sub->id}: " . $e->getMessage());
            }
        }

        $this->info("Selesai. {$paidCount} dari {$unpaidSubscriptions->count()} tagihan berhasil diverifikasi lunas.");
        return self::SUCCESS;
    }
}
