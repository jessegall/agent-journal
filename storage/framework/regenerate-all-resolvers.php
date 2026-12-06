<?php

// Regenerates every subject resolver's generated makers, one model per line of the given file.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

foreach (file($argv[1], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $model) {
    $exit = Illuminate\Support\Facades\Artisan::call('make:resolver', ['model' => $model]);
    if ($exit !== 0) {
        echo "{$model}: ".Illuminate\Support\Facades\Artisan::output();
    }
}
echo "done\n";
