<?php

declare(strict_types=1);

// Run by try-agents-docker-room.sh: one round of the cleaner, with the clock set some hours ahead.
// Arguments: the hours, and a ceiling for the build cache in megabytes when one is to be chosen first.

use App\Engine\Bus\CommandBus;
use App\Engine\Docker\BuildCacheCeiling;
use App\Engine\Docker\UnusedImageCleaner;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;

require '/app/vendor/autoload.php';

$app = require '/app/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (isset($argv[2])) {
    $app->make(CommandBus::class)->dispatch(new UpdateSettingCommand(BuildCacheCeiling::SETTING, (int) $argv[2]));
}

CarbonImmutable::setTestNow(CarbonImmutable::now()->addHours((int) $argv[1]));

Event::listen(static function (MessageLogged $logged): void {
    echo "  {$logged->level}: {$logged->message}\n";
});

$app->make(UnusedImageCleaner::class)();
