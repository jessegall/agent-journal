<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\KeepExtensionData;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\ExtensionRemovalCheck;
use App\Engine\Extensions\Models\Extension;

#[Handles(KeepExtensionDataCommand::class)]
final readonly class KeepExtensionDataHandler extends CommandHandler
{
    public function __construct(private ExtensionRemovalCheck $check) {}

    /**
     * Notes the data as kept.
     */
    public function handle(KeepExtensionDataCommand $command, Extension $extension): Extension
    {
        $this->check->assertNotInstalled($extension);

        return $extension->keepData($command->now);
    }
}
