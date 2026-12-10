<?php

declare(strict_types=1);

namespace App\Mcp\Console;

use App\Agents\Exceptions\FileUnwritable;
use App\Mcp\Support\ContractSnapshot;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * @deprecated
 */
#[AsCommand(name: 'mcp:contract', description: 'Write the published MCP contract snapshot')]
final class ContractSnapshotCommand extends Command
{
    public function handle(ContractSnapshot $snapshot, FileService $files): int
    {
        try {
            $files->write(FilePath::in(RootFolder::Project, ContractSnapshot::PATH), $snapshot->render());
        } catch (FileUnwritable) {
            $this->error('The MCP contract snapshot could not be written.');

            return self::FAILURE;
        }

        $this->line(ContractSnapshot::PATH);

        return self::SUCCESS;
    }
}
