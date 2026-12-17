<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * QrisService - Layanan QRIS Multi-Provider (Static & Dynamic EMVCo QRIS: GoPay default & ShopeePay)
 */
class QrisService
{
    /**
     * Default base static QRIS string GoPay / GoBiz (default provider).
     */
    public const DEFAULT_GOPAY_QRIS = '00020101021126610014COM.GO-JEK.WWW01189360091430490729470210G0490729470303UMI51440014ID.CO.QRIS.WWW0215ID10266456308010303UMI5204899953033605802ID5910Jagat Tech6015TULANGBAWANG BA61053459462070703A01630420E9';

    /**
     * Default base static QRIS string ShopeePay (secondary provider).
     */
    public const DEFAULT_SHOPEEPAY_QRIS = '00020101021126610016ID.CO.SHOPEE.WWW01189360091800235336060208235336060303UMI51440014ID.CO.QRIS.WWW0215ID10265729711860303UMI5204581753033605802ID5910Jagat Tech6015TULANGBAWANG BA61053459462070703A0163045F57';

    /**
     * Default base static QRIS string (Indonesian National QRIS template — default GoPay).
     */
    public const DEFAULT_BASE_QRIS = self::DEFAULT_GOPAY_QRIS;

    /**
     * QRIS service fee codes according to ASPI standard.
     */
    public const FEE_CODE_PERSEN = '55020357';
    public const FEE_CODE_RUPIAH = '55020256';

    /**
     * Get Base QRIS string from configuration sesuai provider aktif (gopay | shopeepay).
     */
    public static function getBaseQrisString(?string $provider = null): string
    {
        $activeProvider = strtolower(trim((string) ($provider ?: ShopeePayService::getDefaultProvider())));
        $isGoPay = in_array($activeProvider, ['gopay', 'gobiz'], true);

        $providerConfig = null;
        $genericConfig = null;

        if (function_exists('config')) {
            try {
                $providerConfig = $isGoPay
                    ? config('services.qris.gopay_base_string')
                    : config('services.qris.shopeepay_base_string');
                $genericConfig = config('services.qris.base_string')
                    ?: config('services.qris.qris_string');
            } catch (\Throwable $e) {
                // Laravel container might not be booted yet
            }
        }

        // Gunakan QRIS_BASE_STRING generik hanya jika cocok dengan provider aktif
        // (mencegah QRIS ShopeePay lama di .env menimpa provider default GoPay)
        if (!empty($genericConfig)) {
            $upper = strtoupper($genericConfig);
            $looksShopee = str_contains($upper, 'ID.CO.SHOPEE');
            $looksGopay  = str_contains($upper, 'COM.GO-JEK');

            if (($isGoPay && $looksGopay) || (!$isGoPay && $looksShopee) || (!$looksShopee && !$looksGopay)) {
                return trim($genericConfig);
            }
        }

        if (!empty($providerConfig)) {
            return trim($providerConfig);
        }

        return $isGoPay ? self::DEFAULT_GOPAY_QRIS : self::DEFAULT_SHOPEEPAY_QRIS;
    }

    /**
     * Generate dynamic QRIS payload and QR image URL.
     *
     * @param array $params [
     *      'amount'      => (int/float) nominal amount,
     *      'service_fee' => (bool) include fee or not,
     *      'fee_type'    => 'persen' | 'rupiah',
     *      'fee_value'   => (float/int) fee amount/percentage (e.g. 0.7),
     *      'base_qris'   => (string|null) custom static QRIS,
     * ]
     * @return array ['status' => 'success', 'qris_string' => string, 'qris_image' => string, 'amount' => float|int|null]
     */
    public static function createQris(array $params = []): array
    {
        $amount     = $params['amount'] ?? null;
        $serviceFee = $params['service_fee'] ?? false;
        $feeType    = $params['fee_type'] ?? 'persen';
        $feeValue   = $params['fee_value'] ?? 0.7;
        $baseQris   = $params['base_qris'] ?? self::getBaseQrisString();

        $dynamicQris = self::generateDynamicQris($amount, $baseQris, $serviceFee, $feeType, $feeValue);
        $imageUrl    = self::getQrCodeUrl($dynamicQris);

        return [
            'status'      => 'success',
            'qris_string' => $dynamicQris,
            'qris_image'  => $imageUrl,
            'amount'      => $amount,
        ];
    }

    /**
     * Generate an EMVCo-compliant Dynamic QRIS payload string with the exact transaction amount.
     *
     * @param float|int|null $amount Transaction amount (e.g. 50783)
     * @param string|null $baseQris Optional static QRIS string to transform
     * @param bool $serviceFee Whether to attach fee tag
     * @param string $feeType 'persen' or 'rupiah'
     * @param float|int $feeValue Fee rate or amount
     * @return string Dynamic QRIS string with embedded nominal and valid CRC16
     */
    public static function generateDynamicQris(
        float|int|null $amount,
        ?string $baseQris = null,
        bool $serviceFee = false,
        string $feeType = 'persen',
        float|int $feeValue = 0.7
    ): string {
        $qris = trim($baseQris ?: self::getBaseQrisString());

        if (empty($qris)) {
            $qris = self::DEFAULT_BASE_QRIS;
        }

        if (!$amount) {
            return $qris;
        }

        // 1. Calculate Tax / Service Fee tag if enabled
        $taxTag = '';
        if ($serviceFee && $feeValue > 0) {
            $feeStr = trim((string) $feeValue);
            $feeCode = ($feeType === 'rupiah') ? self::FEE_CODE_RUPIAH : self::FEE_CODE_PERSEN;
            $taxTag = $feeCode . sprintf('%02d', strlen($feeStr)) . $feeStr;
        }

        // 2. Strip existing CRC (last 4 hex chars at end of string)
        $qrBase = preg_replace('/6304[A-Fa-f0-9]{4}$/i', '', $qris);
        if (str_ends_with($qrBase, '6304')) {
            $qrBase = substr($qrBase, 0, -4);
        }

        // 3. Switch initiation method from static (010211) to dynamic (010212)
        $qrBase = str_replace('010211', '010212', $qrBase);

        // 4. Format Amount Tag (Tag 54)
        $amountInt = (int) round($amount);
        $amountStr = (string) $amountInt;
        $nominalTag = '54' . sprintf('%02d', strlen($amountStr)) . $amountStr;

        // 5. Insert nominal & fee tags before Tag 58 (Country Code: 5802ID)
        if (str_contains($qrBase, '5802ID')) {
            $parts = explode('5802ID', $qrBase, 2);
            $insert = $nominalTag . ($taxTag ? $taxTag : '') . '5802ID';
            $qrFinal = trim($parts[0]) . $insert . trim($parts[1]);
        } elseif (str_contains($qrBase, '5802id')) {
            $parts = explode('5802id', $qrBase, 2);
            $insert = $nominalTag . ($taxTag ? $taxTag : '') . '5802id';
            $qrFinal = trim($parts[0]) . $insert . trim($parts[1]);
        } else {
            $qrFinal = $qrBase . $nominalTag . $taxTag;
        }

        // 6. Append Tag 6304 and calculate CRC16
        $qrFinal .= '6304';
        $crc = self::calculateCrc16($qrFinal);

        return $qrFinal . $crc;
    }

    /**
     * Calculate 16-bit CRC checksum (CRC-16/CCITT-FALSE: poly 0x1021, init 0xFFFF).
     */
    public static function calculateCrc16(string $payload): string
    {
        $crc = 0xFFFF;
        $len = strlen($payload);

        for ($c = 0; $c < $len; $c++) {
            $crc ^= ord($payload[$c]) << 8;
            for ($i = 0; $i < 8; $i++) {
                if ($crc & 0x8000) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    /**
     * Status mutasi QRIS - Mengambil data mutasi dari QRIS Multi-Provider Gateway (GoPay/ShopeePay) jika mode otomatis aktif.
     */
    public static function getMutation(array $filters = []): array
    {
        if (ShopeePayService::isAutomaticMode()) {
            try {
                $pageSize = $filters['pageSize'] ?? 20;
                $provider = $filters['provider'] ?? ShopeePayService::getDefaultProvider();
                $headers = [
                    'X-API-Key'       => ShopeePayService::getApiKey(),
                    'X-QRIS-Provider' => $provider,
                ];
                if ($provider === 'gopay' && ShopeePayService::getGoPayMerchantId()) {
                    $headers['X-GoPay-Merchant-Id'] = ShopeePayService::getGoPayMerchantId();
                }

                $res = \Illuminate\Support\Facades\Http::withHeaders($headers)
                    ->timeout(8)
                    ->get(ShopeePayService::getGatewayUrl() . '/transactions', [
                        'provider' => $provider,
                        'pageSize' => $pageSize,
                    ]);

                if ($res->successful()) {
                    return [
                        'status'   => 'success',
                        'provider' => $provider,
                        'message'  => 'Mutasi QRIS (' . strtoupper($provider) . ') berhasil diambil',
                        'data'     => $res->json('data.transactions') ?? []
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('QrisService::getMutation error: ' . $e->getMessage());
            }
        }

        return [
            'status'  => 'manual',
            'message' => 'Integrasi otomatis sedang tidak aktif atau gateway tidak dapat dijangkau.',
            'data'    => []
        ];
    }

    /**
     * Cek pembayaran langganan melalui ShopeePay Gateway
     */
    public static function checkSubscriptionPayment(\App\Models\Subscription $subscription): ?array
    {
        return ShopeePayService::checkSubscription($subscription);
    }

    /**
     * Get QR Code image URL for the generated QRIS payload.
     */
    public static function getQrCodeUrl(string $payload, int $size = 300): string
    {
        // Jika ada image statis khusus yang dikonfigurasi
        $customImage = null;
        if (function_exists('config')) {
            $customImage = config('services.qris.image_url');
        }
        if (empty($customImage) && function_exists('env')) {
            $customImage = env('QRIS_IMAGE_URL');
        }
        if (!empty($customImage)) {
            return $customImage;
        }

        return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size . '&data=' . urlencode($payload);
    }
}
