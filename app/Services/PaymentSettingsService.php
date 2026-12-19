<?php

namespace App\Services;

class PaymentSettingsService
{
    private string $settingsPath;

    public function __construct()
    {
        $this->settingsPath = WRITEPATH . 'uploads/payment_settings.json';
    }

    public function getSettings(): array
    {
        $defaults = [
            'gateway_mode'          => 'midtrans',
            'midtrans_is_production'=> (bool) filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN),
            'midtrans_client_key'   => (string) env('MIDTRANS_CLIENT_KEY', ''),
            'midtrans_server_key'   => (string) env('MIDTRANS_SERVER_KEY', ''),
            'price'                 => 49000,
            'plan_30d_price'        => 25000,
            'ewallet_number'        => '082283148034',
            'ewallet_name'          => 'CAT CPNS Admin',
            'ewallet_channels'      => 'ShopeePay, DANA, OVO',
            'bank_info'             => '',
            'external_payment_url'  => '',
            'qris_image'            => null,
        ];

        if (! is_file($this->settingsPath)) {
            return $defaults;
        }

        $decoded = json_decode((string) file_get_contents($this->settingsPath), true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        $merged = array_merge($defaults, $decoded);

        // Jika kunci di JSON kosong namun tersedia di .env, gunakan .env sebagai cadangan
        if (empty($merged['midtrans_client_key']) && ! empty($defaults['midtrans_client_key'])) {
            $merged['midtrans_client_key'] = $defaults['midtrans_client_key'];
        }
        if (empty($merged['midtrans_server_key']) && ! empty($defaults['midtrans_server_key'])) {
            $merged['midtrans_server_key'] = $defaults['midtrans_server_key'];
        }

        return $merged;
    }

    public function isMidtransConfigured(?array $settings = null): bool
    {
        $cfg = $settings ?? $this->getSettings();

        return trim((string) ($cfg['midtrans_client_key'] ?? '')) !== ''
            && trim((string) ($cfg['midtrans_server_key'] ?? '')) !== '';
    }

    public function saveSettings(array $data): bool
    {
        $dir = dirname($this->settingsPath);
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true)) {
            return false;
        }

        $encoded = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if ($encoded === false) {
            return false;
        }

        return @file_put_contents($this->settingsPath, $encoded) !== false;
    }
}
