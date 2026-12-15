<?php

namespace App\Services;

class EmailSettingsService
{
    private string $settingsPath;

    public function __construct()
    {
        $this->settingsPath = WRITEPATH . 'uploads/email_settings.json';
    }

    public function getSettings(): array
    {
        $emailCfg = config('Email');
        $defaults = [
            'smtp_host'   => trim((string) $emailCfg->SMTPHost) !== '' ? trim((string) $emailCfg->SMTPHost) : 'smtp.gmail.com',
            'smtp_port'   => (int) $emailCfg->SMTPPort > 0 && trim((string) $emailCfg->SMTPHost) !== '' ? (int) $emailCfg->SMTPPort : 587,
            'smtp_crypto' => trim((string) $emailCfg->SMTPHost) !== '' ? (string) $emailCfg->SMTPCrypto : 'tls',
            'smtp_user'   => trim((string) $emailCfg->SMTPUser),
            'smtp_pass'   => (string) $emailCfg->SMTPPass,
            'from_email'  => trim((string) $emailCfg->fromEmail),
            'from_name'   => trim((string) $emailCfg->fromName) !== '' ? trim((string) $emailCfg->fromName) : 'CAT CPNS',
        ];

        if (! is_file($this->settingsPath)) {
            return $defaults;
        }

        $decoded = json_decode((string) file_get_contents($this->settingsPath), true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        $merged = array_merge($defaults, $decoded);

        // Prioritaskan nilai .env bila SMTPHost & SMTPPass diset lewat environment
        if (trim((string) $emailCfg->SMTPHost) !== '' && (string) $emailCfg->SMTPPass !== '') {
            $merged['smtp_host']   = $defaults['smtp_host'];
            $merged['smtp_port']   = $defaults['smtp_port'];
            $merged['smtp_crypto'] = $defaults['smtp_crypto'];
            $merged['smtp_user']   = $defaults['smtp_user'];
            $merged['smtp_pass']   = $defaults['smtp_pass'];
            $merged['from_email']  = $defaults['from_email'] !== '' ? $defaults['from_email'] : $defaults['smtp_user'];
            $merged['from_name']   = $defaults['from_name'];
        }

        return $merged;
    }

    public function getMaskedSettings(): array
    {
        $settings = $this->getSettings();
        $hasPass  = trim((string) ($settings['smtp_pass'] ?? '')) !== '';
        unset($settings['smtp_pass']);
        $settings['has_password'] = $hasPass;

        return $settings;
    }

    public function isConfigured(): bool
    {
        return $this->getEffectiveMailerConfig() !== null;
    }

    /**
     * Kembalikan konfigurasi siap pakai untuk Services::email($config, false), atau null jika belum diset.
     *
     * @return array<string, mixed>|null
     */
    public function getEffectiveMailerConfig(): ?array
    {
        $cfg      = $this->getSettings();
        $host     = trim((string) ($cfg['smtp_host'] ?? ''));
        $user     = trim((string) ($cfg['smtp_user'] ?? ''));
        $pass     = (string) ($cfg['smtp_pass'] ?? '');
        $port     = (int) ($cfg['smtp_port'] ?? 587);
        $crypto   = (string) ($cfg['smtp_crypto'] ?? 'tls');
        $fromMail = trim((string) ($cfg['from_email'] ?? '')) !== '' ? trim((string) $cfg['from_email']) : $user;
        $fromName = trim((string) ($cfg['from_name'] ?? '')) !== '' ? trim((string) $cfg['from_name']) : 'CAT CPNS';

        if ($host === '' || $user === '' || $pass === '' || $fromMail === '') {
            return null;
        }

        return [
            'protocol'    => 'smtp',
            'SMTPHost'    => $host,
            'SMTPUser'    => $user,
            'SMTPPass'    => $pass,
            'SMTPPort'    => $port > 0 ? $port : 587,
            'SMTPCrypto'  => in_array($crypto, ['tls', 'ssl', ''], true) ? $crypto : 'tls',
            'SMTPTimeout' => 12,
            'mailType'    => 'text',
            'charset'     => 'UTF-8',
            'CRLF'        => "\r\n",
            'newline'     => "\r\n",
            'fromEmail'   => $fromMail,
            'fromName'    => $fromName,
        ];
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
