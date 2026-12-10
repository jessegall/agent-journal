<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Console;

use App\Agents\Exceptions\FileUnwritable;
use App\Deprecated\Mcp\Support\ContractSnapshot;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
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
