<?php

declare(strict_types=1);

/*
 * Has a trial journal know the images of agents its own Docker holds, and gives each account a made-up sign-in, as real
 * ones are never copied; prepare-starts.sh gives it what it needs:
 *   php tests/Hooks/prepare-starts.php <file with the tag and the id of each image> <notes on built images>
 *       <file with the name of each volume and when it was made>
 */

use App\Drivers\AgentImageBuilder;
use App\Engine\Docker\DockerClient;
use App\Engine\Drivers\Accounts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Sessions\Models\DriverImage;
use Domain\Toolkits\Images\BuildTargetResolver;
use Domain\Toolkits\Models\ToolkitBuild;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

$application = require $root.'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

$machine = $application->make(DockerClient::class)->imageMachine();
$digests = [];

foreach (file($_SERVER['argv'][1], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    [$tag, $digest] = explode(' ', $line);

    foreach (DB::table('driver_images')->where('private_tag', $tag)->pluck('image_digest')->filter() as $before) {
        $digests[$before] = $digest;
    }

    $known = DriverImage::query()->where('private_tag', $tag)
        ->update(['machine' => $machine->id, 'platform' => $machine->platform(), 'image_digest' => $digest]);

    echo "{$tag}: {$known}", PHP_EOL;
}

$builder = $application->make(AgentImageBuilder::class);

// Nothing can be built here without a network, so the newest image of a program counts as the one this version asks for.
foreach ($application->make(AccountProviderRegistry::class)->all() as $provider) {
    $wanted = $builder->definition($provider);
    $images = DriverImage::query()->where('machine', $machine->id)->where('status', 'published');

    if ($images->clone()->where('content_key', $wanted->key)->exists()) {
        continue;
    }

    $newestId = $images->where('name', $wanted->name)->max('id');

    DriverImage::query()->whereKey($newestId)->update(['content_key' => $wanted->key]);

    echo "{$wanted->name}: the newest image is that of this version", PHP_EOL;
}

$targets = $application->make(BuildTargetResolver::class);

// A build counts for the image and the Docker it was made on, and both have another name here: the newest good build of
// each selection moves to those of this Docker.
foreach ($application->make(AccountProviderRegistry::class)->all() as $provider) {
    $target = $targets->observe($provider->key())->target;

    $builds = ToolkitBuild::query()->where('status', 'ready')->where('target->provider', $provider->key())
        ->orderByDesc('id')->get()->unique('selection_digest');

    foreach ($builds as $build) {
        $attempts = DB::table('toolkit_attempts')->where('toolkit_build_id', $build->id);

        foreach ($attempts->pluck('image_digest', 'id') as $id => $before) {
            DB::table('toolkit_attempts')->where('id', $id)->update(['image_digest' => $digests[$before] ?? $before]);
        }

        DB::table('toolkit_builds')->where('id', $build->id)
            ->update(['target' => json_encode($target->toArray()), 'target_digest' => $target->digest()]);

        echo "{$provider->key()}: the build of ".substr($build->selection_digest, 0, 8).' counts for this Docker', PHP_EOL;
    }
}

$logins = $application->make(LoginFileWriter::class);

// A folder is recognised by when its volume was made, which is later for a copy.
foreach (file($_SERVER['argv'][3], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    [$name, $madeAt] = explode(' ', $line);

    DB::table('project_storage')->where('location', $name)->whereNotNull('volume')->update(['volume->createdAt' => $madeAt]);
}

if (is_file($_SERVER['argv'][2])) {
    foreach (json_decode((string) file_get_contents($_SERVER['argv'][2]), true, flags: JSON_THROW_ON_ERROR) as $key => $note) {
        Cache::forever($key, $note);
    }
}

foreach (Account::query()->get() as $account) {
    $logins->write($account->id, $account->provider, '{"token":"made-up"}');
}
