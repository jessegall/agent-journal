<?php

declare(strict_types=1);

namespace Domain\Projects\Files;

use App\Http\TerminalMenus\Contracts\TerminalFileSource;
use Override;

/**
 * The files that send and get the files of a project on a computer, with those the containers of a project use as well.
 */
final readonly class ProjectTerminalFiles implements TerminalFileSource
{
    /**
     * The files the containers of a project use as well, by their path on a computer.
     */
    private const array SHARED_FILES = [
        'host/file-list.sh' => 'file-list/list.sh',
        'lib/agent-guides.sh' => 'checkout/lib/agent-guides.sh',
        'lib/copy-state.sh' => 'checkout/lib/copy-state.sh',
        'lib/private-paths.sh' => 'file-transfer/private-paths.sh',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function terminalFolder(): string
    {
        return self::pathOf('terminal');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sharedTerminalFiles(): array
    {
        return array_map(self::pathOf(...), self::SHARED_FILES);
    }

    /**
     * The path in the resources of the domain, in full.
     */
    private static function pathOf(string $path): string
    {
        return dirname(__DIR__, 2)."/resources/{$path}";
    }
}
