<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\DeleteExtensionData;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\ExtensionDataDeleter;
use App\Engine\Extensions\ExtensionRemovalCheck;
use App\Engine\Extensions\Models\Extension;

#[Handles(DeleteExtensionDataCommand::class)]
final readonly class DeleteExtensionDataHandler extends CommandHandler
{
    public function __construct(
        private ExtensionRemovalCheck $check,
        private ExtensionDataDeleter $deleter,
    ) {}

    /**
     * Deletes the data once a yes to deleting it was handed over.
     */
    public function handle(DeleteExtensionDataCommand $command, Extension $extension): Extension
    {
        $this->check->assertNotInstalled($extension);

        $types = $this->deleter->delete($extension);

        return $extension->dataDeleted($types);
    }
}
