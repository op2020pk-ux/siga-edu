<?php
// /opt/lampp/htdocs/siga-edu/core/PdfGenerator.php
class PdfGenerator
{
    public static function saveDocumentHtml(string $filename, string $htmlContent): string
    {
        $dir = '/opt/lampp/htdocs/siga-edu/public/uploads/documents';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $cleanName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $filename);
        $fullPath = $dir . '/' . $cleanName;
        file_put_contents($fullPath, $htmlContent);
        return 'uploads/documents/' . $cleanName;
    }
}