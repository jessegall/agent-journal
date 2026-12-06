<?php

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$findings = (new ReflectionMethod(Tests\Architecture\ModelQueryOwnershipTest::class, 'projectFindings'))->invoke(null);
$before = Tests\Architecture\Support\ModelQueryBaseline::decoded(shell_exec('git show HEAD:tests/Architecture/Support/model-query-baseline.json'));

foreach ($findings as $path => $signatures) {
    foreach ($signatures as $signature => $count) {
        $limit = $before[$path][$signature] ?? 0;
        if ($count > $limit) {
            echo "GROWN {$path}: {$signature} ({$count}, was {$limit})\n";
        }
    }
}

if (($argv[1] ?? '') === '--write') {
    file_put_contents(Tests\Architecture\Support\ModelQueryBaseline::FILE, json_encode($findings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    echo "written\n";
}
