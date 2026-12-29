<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\KeepExtensionVersion;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;

#[Handles(KeepExtensionVersionCommand::class)]
final readonly class KeepExtensionVersionHandler extends CommandHandler
{
    /**
     * Keeps the version with its extension.
     */
    public function handle(KeepExtensionVersionCommand $command): ExtensionVersion
    {
        $data = $command->extension;

        $extension = Extension::query()->forPackage($data->package)->option()
            ->getOrCall(static fn (): Extension => Extension::create($data));

        return $extension->addVersion($command->version);
    }
}
