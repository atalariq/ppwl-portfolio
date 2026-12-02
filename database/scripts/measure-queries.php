<?php

declare(strict_types=1);

/*
 * Reproduces the query measurements in p13-cache-queue/report.typ.
 *
 * Seed a disposable database first, then run:
 *
 * DB_CONNECTION=sqlite DB_DATABASE=/tmp/ppwl-measure.sqlite \
 * CACHE_STORE=database QUEUE_CONNECTION=database SESSION_DRIVER=file \
 * php database/scripts/measure-queries.php
 *
 * SESSION_DRIVER=file keeps session-table queries out of the count.
 */

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$pages = [
    '/' => 'home',
    '/about' => 'about',
    '/experience' => 'experience',
    '/education' => 'education',
    '/projects' => 'projects',
];

$counters = ['total' => 0, 'domain' => 0];

DB::listen(function ($query) use (&$counters): void {
    $counters['total']++;

    if (! str_contains($query->sql, '"cache"') && ! str_contains($query->sql, '`cache`')) {
        $counters['domain']++;
    }
});

foreach ($pages as $path => $label) {
    Cache::flush();

    $loads = [];

    for ($i = 0; $i < 2; $i++) {
        $counters = ['total' => 0, 'domain' => 0];

        $request = Request::create($path, 'GET');
        $response = $kernel->handle($request);
        $response->getContent();
        $kernel->terminate($request, $response);

        $loads[] = $counters;
    }

    printf(
        "%-12s total %d/%d  domain %d/%d\n",
        $label,
        $loads[0]['total'],
        $loads[1]['total'],
        $loads[0]['domain'],
        $loads[1]['domain'],
    );
}
