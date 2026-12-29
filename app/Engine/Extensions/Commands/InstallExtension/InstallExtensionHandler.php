<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\InstallExtension;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\ExtensionInstallSupport;
use App\Engine\Extensions\Jobs\RequestExtensionInstall;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Updates\Enums\ExtensionChange;
use Generator;

#[Handles(InstallExtensionCommand::class)]
final readonly class InstallExtensionHandler extends CommandHandler
{
    public function __construct(
        private ExtensionInstallSupport $support,
    ) {}

    /**
     * Keeps the yes on the version and asks the updater for it after the commit.
     *
     * @param  Actor  $actor
     * @param  ExtensionVersion  $version
     * @return Generator<int, RequestExtensionInstall, mixed, null>
     */
    public function handle(Actor $actor, ExtensionVersion $version): Generator
    {
        $this->support->requireSupported();

        $version->approve($actor);

        $this->support->requireUpdaterFree();

        $change = $this->support->claimUpdater(ExtensionChange::Install, $version->id);

        yield new RequestExtensionInstall($version->id, $change->id);

        return null;
    }
}
