<?php

declare(strict_types=1);

/**
 * Writes _ide_helper_scopes.php, an IDE-only file that lists every model's query scopes on Eloquent's builder.
 *
 *   php -d memory_limit=1G tools/model-documents/scope-stubs.php
 */

use Illuminate\Contracts\Console\Kernel;
use Tools\ModelDocs\ScopeStubWriter;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$stubs = ScopeStubWriter::of([base_path('app'), base_path('domain')]);
file_put_contents(base_path('_ide_helper_scopes.php'), $stubs->file());
echo "Wrote _ide_helper_scopes.php: {$stubs->scopeCount()} scopes.\n";
