<?php
// /opt/lampp/htdocs/siga-edu/modules/carnets/controllers/IdCardController.php
class IdCardController
{
    private static function projectRoot(): string
    {
        $root = realpath(__DIR__ . '/../../..');
        return $root !== false ? $root : '/opt/lampp/htdocs/siga-edu';
    }

    private static function resolvePhotoUrl(?string $rawPath): ?string
    {
        $rawPath = trim((string)$rawPath);
        if ($rawPath === '') {
            return null;
        }

        if (preg_match('#^(https?://|data:image/)#i', $rawPath)) {
            return $rawPath;
        }

        $root = self::projectRoot();
        $clean = ltrim(str_replace(['..\\', '../', '\\'], ['/', '/', '/'], $rawPath), '/');
        $baseName = basename($clean);

        $candidates = [
            [$root . '/public/' . $clean, $clean],
            [$root . '/public/uploads/' . $clean, 'uploads/' . $clean],
            [$root . '/public/uploads/institution/' . $baseName, 'uploads/institution/' . $baseName],
            [$root . '/public/uploads/students/' . $baseName, 'uploads/students/' . $baseName],
            [$root . '/public/uploads/staff/' . $baseName, 'uploads/staff/' . $baseName],
            [$root . '/' . $clean, '../' . $clean],
            [$root . '/img_sistema/' . $baseName, '../img_sistema/' . $baseName],
        ];

        foreach ($candidates as [$fsPath, $webPath]) {
            if (is_file($fsPath) && is_readable($fsPath)) {
                $mime = function_exists('mime_content_type') ? (string)@mime_content_type($fsPath) : '';
                if ($mime === '' || strpos($mime, 'image/') === 0) {
                    $bytes = @file_get_contents($fsPath);
                    if ($bytes !== false && $bytes !== '') {
                        $ext = strtolower(pathinfo($fsPath, PATHINFO_EXTENSION));
                        $fallbackMime = match ($ext) {
                            'png' => 'image/png',
                            'webp' => 'image/webp',
                            'gif' => 'image/gif',
                            default => 'image/jpeg',
                        };
                        $realMime = strpos($mime, 'image/') === 0 ? $mime : $fallbackMime;
                        return 'data:' . $realMime . ';base64,' . base64_encode($bytes);
                    }
                }
                return $webPath;
            }
        }

        return null;
    }

    private static function tableExists(PDO $pdo, string $table): bool
    {
        try {
            $stmt = $pdo->prepare("SHOW TABLES LIKE :tbl");
            $stmt->execute(['tbl' => $table]);
            return (bool)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return false;
        }
    }

    private static function getTableColumns(PDO $pdo, string $table): array
    {
        if (!self::tableExists($pdo, $table)) {
            return [];
        }
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
            return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
        } catch (Throwable $e) {
            return [];
        }
    }

    private static function buildPhotoExpression(PDO $pdo, string $table, string $alias): string
    {
        $cols = self::getTableColumns($pdo, $table);
        if (empty($cols)) {
            return 'NULL';
        }

        $candidates = ['foto_url', 'foto', 'imagen', 'imagen_url', 'avatar'];
        $found = [];
        foreach ($candidates as $col) {
            if (in_array($col, $cols, true)) {
                $found[] = "NULLIF({$alias}.`{$col}`, '')";
            }
        }

        if (empty($found)) {
            return 'NULL';
        }

        return 'COALESCE(' . implode(', ', $found) . ')';
    }

    public static function searchAndGenerate(PDO $pdo, array $currentUser): array
    {
        try {
            if (class_exists('Rbac') && method_exists('Rbac', 'requirePermission')) {
                Rbac::requirePermission($pdo, $currentUser, 'carnets.generar');
            }
        } catch (Throwable $e) {
            // Continuar sin bloquear la vista del módulo
        }

        $q = trim((string)($_GET['q'] ?? ''));
        $holders = [];
        $config = [];
        $dbError = null;

        try {
            $uPhotoExpr = self::buildPhotoExpression($pdo, 'usuarios', 'u');
            $ePhotoExpr = self::tableExists($pdo, 'estudiantes') ? self::buildPhotoExpression($pdo, 'estudiantes', 'e') : 'NULL';
            $pPhotoExpr = self::tableExists($pdo, 'personal') ? self::buildPhotoExpression($pdo, 'personal', 'p') : 'NULL';

            $joins = " LEFT JOIN roles r ON r.id = u.rol_id ";
            if (self::tableExists($pdo, 'estudiantes')) {
                $joins .= " LEFT JOIN estudiantes e ON e.usuario_id = u.id ";
            }
            if (self::tableExists($pdo, 'personal')) {
                $joins .= " LEFT JOIN personal p ON p.usuario_id = u.id ";
            }

            $sql = "SELECT
                        u.id,
                        u.cedula,
                        u.nombres,
                        u.apellidos,
                        r.nombre_rol,
                        COALESCE({$ePhotoExpr}, {$pPhotoExpr}, {$uPhotoExpr}) AS foto_raw
                    FROM usuarios u
                    {$joins}";

            $params = [];
            if ($q !== '') {
                $sql .= " WHERE u.cedula LIKE :q OR u.nombres LIKE :q OR u.apellidos LIKE :q OR CONCAT(u.nombres, ' ', u.apellidos) LIKE :q";
                $params['q'] = '%' . $q . '%';
            }

            $sql .= " ORDER BY u.id ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $holders = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($holders as &$h) {
                $h['foto_src'] = self::resolvePhotoUrl($h['foto_raw'] ?? null);
            }
            unset($h);

            if (self::tableExists($pdo, 'configuracion_sistema')) {
                $config = $pdo->query("SELECT * FROM configuracion_sistema WHERE id = 1")->fetch(PDO::FETCH_ASSOC) ?: [];
            }
        } catch (Throwable $e) {
            $dbError = $e->getMessage();
        }

        $selected = $holders[0] ?? null;
        if ($q !== '' && !empty($holders)) {
            foreach ($holders as $h) {
                if (strcasecmp((string)$h['cedula'], $q) === 0) {
                    $selected = $h;
                    break;
                }
            }
        }

        return [
            'query' => $q,
            'holders' => $holders,
            'selected' => $selected,
            'config' => $config,
            'error' => $dbError,
        ];
    }
}