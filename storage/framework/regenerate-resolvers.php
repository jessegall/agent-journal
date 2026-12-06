<?php

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

foreach (file(__DIR__.'/models.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $model) {
    if ($kernel->call('make:resolver', ['model' => $model]) !== 0) {
        echo "FAILED {$model}\n";
    }
}
echo "done\n";
