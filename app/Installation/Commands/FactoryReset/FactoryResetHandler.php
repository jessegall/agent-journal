<?php

declare(strict_types=1);

namespace App\Installation\Commands\FactoryReset;

use App\Bus\Contracts\CommandHandler;
use App\Installation\Exceptions\FactoryResetRefused;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;

/**
 * Leaves the request the updater carries out on its next round, once the owner typed the confirmation sentence.
 */
final readonly class FactoryResetHandler implements CommandHandler
{
    public function __construct(
        private FileService $files,
        #[Config('journal.installation.factory_reset')]
        private string $request,
    ) {}

    public function handle(FactoryResetCommand $command): void
    {
        if ($command->typedConfirmation !== FactoryResetCommand::CONFIRMATION) {
            throw FactoryResetRefused::notConfirmed();
        }

        $this->files->write(FilePath::in(RootFolder::Project, $this->request), FactoryResetCommand::CONFIRMATION);
    }
}
