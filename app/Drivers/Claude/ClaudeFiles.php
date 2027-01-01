<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Docker\Dto\SealPaths;
use App\Engine\Attributes\KeyedByName;
use App\Engine\Drivers\Accounts\Dto\InstructionFileFormat;
use App\Engine\Drivers\Accounts\Providers\ProviderFiles;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * The files and folders Claude works with.
 */
final readonly class ClaudeFiles extends ProviderFiles
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resourceFolder(): string
    {
        return __DIR__.'/resources';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function homeCacheFolders(): array
    {
        return ['.claude'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openRunFolders(): array
    {
        return ['projects', 'skills', 'plugins', 'plans'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function skillFolders(): array
    {
        return ['.claude/skills'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function instructionFiles(): InstructionFileFormat
    {
        return new InstructionFileFormat(
            files: ['CLAUDE.md', '.claude/CLAUDE.md'],
            readsEveryFile: true,
            importPrefix: Option::fromValue('@'),
            importDepth: 4,
            maxBytes: new None(),
            privateFiles: ['CLAUDE.local.md'],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sessionsPathInContainer(): string
    {
        return '/home/agent/.claude/projects';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function terminalFolder(): string
    {
        return resource_path('terminal-drivers/claude');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    #[KeyedByName('the name the file has on the machine')]
    public function sharedTerminalFiles(): array
    {
        $folder = $this->resourceFolder();

        return [
            'claude-context-usage.jq' => "{$folder}/context-usage.jq",
            'claude-hook-facts.sh' => "{$folder}/lib/hook-facts.sh",
            'claude-status-line.sh' => "{$folder}/status-line.sh",
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sealPaths(): SealPaths
    {
        return parent::sealPaths()->restoring('/etc/claude-code/', '/usr/local/bin/journal-status-line');
    }
}
