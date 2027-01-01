<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\UninstallExtension;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Extensions\Data\ExtensionRemovalData;
use App\Engine\Extensions\ExtensionInstallSupport;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\ExtensionRemovalCheck;
use App\Engine\Extensions\Jobs\RequestExtensionRemoval;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Sharing\SharedTypeCloser;
use App\Engine\Updates\Enums\ExtensionChange;
use Generator;

#[Handles(UninstallExtensionCommand::class)]
final readonly class UninstallExtensionHandler extends CommandHandler
{
    public function __construct(
        private ExtensionRemovalCheck $check,
        private ExtensionInstallSupport $support,
        private DomainRegistry $domains,
        private ExtensionList $extensions,
        private SharedTypeCloser $shared,
    ) {}

    /**
     * Keeps the yes on the extension, ends what is shared of its records and asks the updater for the uninstall after
     * the commit.
     *
     * @param  UninstallExtensionCommand  $command
     * @param  Actor  $actor
     * @param  Extension  $extension
     * @return Generator<int, RequestExtensionRemoval, mixed, null>
     */
    public function handle(UninstallExtensionCommand $command, Actor $actor, Extension $extension): Generator
    {
        $removal = ExtensionRemovalData::from([
            'deletesData' => $command->deletesData,
            'backsUp' => $command->backsUp,
        ]);

        $extension->approveUninstall($actor, $removal, $this->check);

        $domains = $this->domains->domainsOf($this->extensions->domainsOfPackage($extension->package));

        $this->shared->close([...$domains, ...$this->domains->dependantsOfAll($domains)]);

        $type = $command->deletesData ? ExtensionChange::UninstallDelete : ExtensionChange::UninstallKeep;
        $change = $this->support->claimUpdater($type, $extension->id);

        yield new RequestExtensionRemoval($extension->id, $command->deletesData, $change->id);

        return null;
    }
}
