<?php

declare(strict_types=1);

/**
 * Pemeriksaan lingkungan PHP untuk pengembangan dan test.
 *
 * Dipakai dua cara:
 * - `php scripts/doctor.php` mencetak laporan lalu keluar dengan kode 1 kalau ada masalah.
 * - `tests/bootstrap.php` meng-require file ini dan memakai ppwl_environment_problems().
 */
const PPWL_REQUIRED_EXTENSIONS = [
    'gd',
    'intl',
    'zip',
    'mbstring',
    'openssl',
    'curl',
    'fileinfo',
    'tokenizer',
    'xml',
];

const PPWL_REQUIRED_PDO_DRIVERS = [
    'mysql',
    'sqlite',
];

/**
 * @return list<string>
 */
function ppwl_environment_problems(): array
{
    $problems = [];

    if (PHP_VERSION_ID < 80500) {
        $problems[] = sprintf('PHP %s terpasang, minimal 8.5.', PHP_VERSION);
    }

    foreach (PPWL_REQUIRED_EXTENSIONS as $extension) {
        if (! extension_loaded($extension)) {
            $problems[] = sprintf('Ekstensi %s tidak dimuat.', $extension);
        }
    }

    $drivers = class_exists(PDO::class) ? PDO::getAvailableDrivers() : [];

    foreach (PPWL_REQUIRED_PDO_DRIVERS as $driver) {
        if (! in_array($driver, $drivers, true)) {
            $problems[] = sprintf('Driver PDO %s tidak tersedia.', $driver);
        }
    }

    if (extension_loaded('gd')) {
        $info = gd_info();

        if (empty($info['JPEG Support'])) {
            $problems[] = 'GD tidak punya dukungan JPEG. UploadedFile::fake()->image(\'*.jpg\') akan gagal dengan pesan "imagejpeg function is not defined".';
        }

        foreach (['imagecreatetruecolor', 'imagejpeg', 'imagepng'] as $function) {
            if (! function_exists($function)) {
                $problems[] = sprintf('Fungsi %s tidak tersedia, padahal test membuat gambar palsu.', $function);
            }
        }
    } else {
        $problems[] = 'Ekstensi gd tidak dimuat, sehingga test tidak dapat membuat gambar palsu.';
    }

    return $problems;
}

/**
 * @return array<string, string> label => keterangan
 */
function ppwl_environment_report(): array
{
    $rows = [
        'PHP' => PHP_VERSION.' ('.PHP_SAPI.')',
        'Binary' => PHP_BINARY,
    ];

    foreach (PPWL_REQUIRED_EXTENSIONS as $extension) {
        $rows[$extension] = extension_loaded($extension) ? 'ok' : 'hilang';
    }

    $drivers = class_exists(PDO::class) ? PDO::getAvailableDrivers() : [];

    foreach (PPWL_REQUIRED_PDO_DRIVERS as $driver) {
        $rows['pdo:'.$driver] = in_array($driver, $drivers, true) ? 'ok' : 'hilang';
    }

    if (extension_loaded('gd')) {
        $info = gd_info();
        $rows['gd: JPEG'] = empty($info['JPEG Support']) ? 'hilang' : 'ok';
        $rows['gd: PNG'] = empty($info['PNG Support']) ? 'hilang' : 'ok';
        $rows['gd: FreeType'] = empty($info['FreeType Support']) ? 'hilang' : 'ok';
        $rows['gd: imagejpeg'] = function_exists('imagejpeg') ? 'ok' : 'hilang';
    }

    $node = @shell_exec('node --version 2>/dev/null');

    $rows['node'] = is_string($node) && trim($node) !== ''
        ? trim($node).' (tidak wajib untuk test)'
        : 'tidak terpasang (tidak wajib untuk test)';

    return $rows;
}

if (PHP_SAPI === 'cli' && basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'doctor.php') {
    $report = ppwl_environment_report();
    $width = max(array_map('strlen', array_keys($report))) + 2;

    echo "Lingkungan PHP untuk PPWL\n";
    echo str_repeat('-', 52)."\n";

    foreach ($report as $label => $value) {
        printf("%-{$width}s %s\n", $label, $value);
    }

    $problems = ppwl_environment_problems();

    echo str_repeat('-', 52)."\n";

    if ($problems === []) {
        echo "Semua pemeriksaan lulus.\n";
        exit(0);
    }

    echo 'Ada '.count($problems)." masalah:\n";

    foreach ($problems as $problem) {
        echo ' - '.$problem."\n";
    }

    echo "\nJalankan: mise run php:install && mise run doctor\n";
    exit(1);
}
