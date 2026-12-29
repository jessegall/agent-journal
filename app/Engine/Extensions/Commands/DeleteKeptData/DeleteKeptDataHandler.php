<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\DeleteKeptData;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Data\ExtensionRemovalData;
use App\Engine\Extensions\ExtensionInstallSupport;
use App\Engine\Extensions\ExtensionRemovalCheck;
use App\Engine\Extensions\Jobs\RequestExtensionRemoval;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Updates\Enums\ExtensionChange;
use Generator;

#[Handles(DeleteKeptDataCommand::class)]
final readonly class DeleteKeptDataHandler extends CommandHandler
{
    public function __construct(
        private ExtensionRemovalCheck $check,
        private ExtensionInstallSupport $support,
    ) {}

    /**
     * Keeps the yes on the extension and asks the updater for it after the commit.
     *
     * @param  DeleteKeptDataCommand  $command
     * @param  Actor  $actor
     * @param  Extension  $extension
     * @return Generator<int, RequestExtensionRemoval, mixed, null>
     */
    public function handle(DeleteKeptDataCommand $command, Actor $actor, Extension $extension): Generator
    {
        $removal = ExtensionRemovalData::from([
            'deletesData' => true,
            'backsUp' => $command->backsUp,
        ]);

        $extension->approveDeletion($actor, $removal, $this->check);

        $type = ExtensionChange::UninstallDelete;
        $change = $this->support->claimUpdater($type, $extension->id);

        yield new RequestExtensionRemoval($extension->id, true, $change->id);

        return null;
    }
}
