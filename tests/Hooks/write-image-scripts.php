<?php

declare(strict_types=1);

/*
 * Writes a folder per provider with a recipe that puts the scripts of this version of the journal in an image that is
 * there already, so a recording plays with them before that version is installed anywhere:
 *   php tests/Hooks/write-image-scripts.php <folder>
 * A step that fetches or installs something is left out: a change of one needs a real build.
 */

use App\Drivers\AgentImageBuilder;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

$application = require $root.'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

$files = $application->make(Filesystem::class);
$builder = $application->make(AgentImageBuilder::class);

foreach ($application->make(AccountProviderRegistry::class)->all() as $provider) {
    $source = $builder->imageFor($provider)->contextFolder();
    $target = "{$_SERVER['argv'][1]}/{$provider->key()}";

    $files->deleteDirectory($target);
    $files->ensureDirectoryExists($target);

    $steps = explode("\n", str_replace("\\\n", ' ', $files->get("{$source}/Dockerfile")));
    $kept = [];

    foreach ($steps as $step) {
        $words = preg_split('/\s+/', trim($step), flags: PREG_SPLIT_NO_EMPTY);

        if (str_starts_with($step, 'RUN chmod ')) {
            // The image has these settings of Git already, and Git refuses to write one over several.
            $kept[] = str_replace('git config --system url.', 'git config --system --replace-all url.', $step);
        }

        if (($words[0] ?? null) !== 'COPY') {
            continue;
        }

        $names = array_filter(array_slice($words, 1, -1), static fn (string $word): bool => ! str_starts_with($word, '--'));

        if (! array_all($names, static fn (string $name): bool => $files->isFile("{$source}/{$name}"))) {
            continue;
        }

        foreach ($names as $name) {
            $files->copy("{$source}/{$name}", "{$target}/{$name}");
        }

        $kept[] = $step;
    }

    $files->put("{$target}/Dockerfile", implode("\n", ['ARG REAL', 'FROM ${REAL}', 'USER root', ...$kept, 'USER agent', '']));

    echo "{$provider->key()}: ".count($kept).' steps', PHP_EOL;
}
