<?php

declare(strict_types=1);

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\TurnQueue;
use App\Models\User;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Tests\Fixtures\UpdateHandover\WaitForHandover;

if (getenv('JOURNAL_ISOLATED_TRIAL') !== 'yes') {
    exit(2);
}

require '/app/vendor/autoload.php';
$app = require '/app/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$mode = getenv('JOURNAL_PROBE_TURN');

if (in_array($mode, ['rolling', 'held'], true)) {
    $app->make(Factory::class)->connection(TurnQueue::CONNECTION)->push(new WaitForHandover($mode));

    return;
}

$bus = $app->make(CommandBus::class);
$user = User::query()->firstOwner()->first();

if ($user === null) {
    $password = Str::random(48);
    $command = new CreateFirstUserCommand('Update', 'Probe', 'update-probe@example.test', $password);
    $user = $bus->dispatch($command);
}

$app->make(CurrentActor::class)->actAs($user);
$inbox = $app->make(InboxesApi::class)->createFor($user, 'Update probe');

$token = Str::random(40);
$hash = DriverRun::hashOf($token);
$command = new CreateDriverRunCommand($user->actorId(), $inbox->id, $hash, StreamJsonDriver::class);
$bus->dispatch($command);

umask(0077);
$folder = storage_path('installation/updates');
$files = $app->make(Filesystem::class);
$files->ensureDirectoryExists($folder);
$files->put($folder.'/development-probe-token', $token);
