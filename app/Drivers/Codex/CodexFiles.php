<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Engine\Docker\Dto\SealPaths;
use App\Engine\Attributes\KeyedByName;
use App\Engine\Drivers\Accounts\Dto\InstructionFileFormat;
use App\Engine\Drivers\Accounts\Providers\ProviderFiles;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * The files and folders Codex works with.
 */
final readonly class CodexFiles extends ProviderFiles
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
        return ['.codex'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openRunFolders(): array
    {
        return ['sessions', 'skills'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function skillFolders(): array
    {
        return ['.agents/skills'];
    }

    /**
     * AGENTS.override.md wins over AGENTS.md, nothing is imported, and it reads as many bytes as project_doc_max_bytes
     * says in the settings the journal gives it (https://developers.openai.com/codex/guides/agents-md/).
     */
    #[Override]
    public function instructionFiles(): InstructionFileFormat
    {
        return new InstructionFileFormat(
            files: ['AGENTS.override.md', 'AGENTS.md'],
            readsEveryFile: false,
            importPrefix: new None(),
            importDepth: 0,
            maxBytes: Option::fromValue(131072),
            privateFiles: [],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sessionsPathInContainer(): string
    {
        return '/home/agent/.codex/sessions';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function terminalFolder(): string
    {
        return resource_path('terminal-drivers/codex');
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
            'codex-context-usage.jq' => "{$folder}/context-usage.jq",
            'codex-hooks.json' => "{$folder}/hooks.json",
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sealPaths(): SealPaths
    {
        return parent::sealPaths()->restoring('/etc/codex/', '/usr/local/bin/node');
    }
}
