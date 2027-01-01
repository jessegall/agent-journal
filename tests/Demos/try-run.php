<?php

declare(strict_types=1);

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Models\User;
use Domain\Demos\Commands\CreateDemo\CreateDemoCommand;
use Domain\Demos\Commands\DeleteDemo\DeleteDemoCommand;
use Domain\Demos\Commands\StopDemo\StopDemoCommand;
use Domain\Demos\Data\MakeDemoData;
use Domain\Demos\Jobs\InstallDemoRuntime;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoRuntime;
use Domain\Demos\Support\DemoSockets;
use Domain\Demos\Support\DemoSources;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Support\BundleFiles;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Http;

// One step of try-run.sh, run inside the journal's app container, as the first user of the journal.

require '/app/vendor/autoload.php';

$app = require '/app/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$actorId = (string) User::query()->value('id');
$app->make(CurrentActor::class)->actAs($app->make(ActorResolver::class)->actorOf($actorId));

[, $step] = $argv;
$value = $argv[2] ?? '';
$commands = $app->make(CommandBus::class);

if ($step === 'project') {
    $project = $app->make(ProjectsApi::class)->startRepository('demo-trial-'.bin2hex(random_bytes(3)));

    echo $project->id, ' ', $app->make(BundleFiles::class)->openStore($project->id), PHP_EOL;
}

if ($step === 'image') {
    $isInstalled = $app->make(DemoRuntime::class)->installed()->isDefined();

    if (! $isInstalled) {
        $app->make(Dispatcher::class)->dispatch(new InstallDemoRuntime());
    }

    echo $isInstalled ? 'installed' : 'missing', PHP_EOL;
}

if ($step === 'start') {
    $commit = $argv[3];
    $sources = $app->make(DemoSources::class);
    $sources->save($value, $commit, 'Dockerfile');

    $data = MakeDemoData::from([
        'commit' => $commit,
        'name' => 'Trial',
        'file' => 'Dockerfile',
        'service' => 'web',
        'port' => (int) ($argv[4] ?? 8080),
    ]);
    $demo = $commands->dispatch(new CreateDemoCommand($value, $data, $sources->bytesOf($value, $commit)));

    echo $demo->id, ' ', $demo->slug, PHP_EOL;
}

if ($step === 'state') {
    $demo = Demo::query()->findOrFail($value);

    echo $demo->state->value, ' ', $demo->failure?->value, PHP_EOL;
}

if ($step === 'page') {
    $demo = Demo::query()->findOrFail($value);
    $socket = $app->make(DemoSockets::class)->pathOf($demo->id, $demo->run_number);

    echo Http::withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $socket]])->timeout(5)->get('http://demo/')->body(),
        PHP_EOL;
}

if ($step === 'stop') {
    $commands->dispatch(new StopDemoCommand($value));
}

if ($step === 'delete') {
    $commands->dispatch(new DeleteDemoCommand($value));
}
