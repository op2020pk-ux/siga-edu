<?php
// /opt/lampp/htdocs/siga-edu/core/QrCodeService.php
class QrCodeService
{
    public static function generateToken(string $prefix, string $seed): string
    {
        $hash = strtoupper(substr(hash('sha256', $prefix . '|' . $seed . '|' . microtime(true)), 0, 12));
        return strtoupper($prefix) . '-' . $hash;
    }

    public static function renderBlock(string $code, string $label = 'Verificación'): string
    {
        $safeCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
        $safeLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
        return '<div class="qr-box">' . $safeLabel . ': ' . $safeCode . '</div>';
    }
}