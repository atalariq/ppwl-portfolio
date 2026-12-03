<?php

require __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/../scripts/doctor.php';

$problems = ppwl_environment_problems();

if ($problems !== []) {
    throw new RuntimeException(
        "Environment test belum siap:\n - ".implode("\n - ", $problems)
        ."\n\nJalankan: mise run php:install && mise run doctor"
    );
}
