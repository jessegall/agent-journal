<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Files;

use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Http\TerminalMenus\Contracts\PregeneratedFile;
use Override;

/**
 * The names of every program's private project files, one to a line, as each provider names its own; the scripts read
 * them to keep those files out of what leaves the machine.
 */
final readonly class PrivateFilesFile implements PregeneratedFile
{
    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function path(): string
    {
        return 'resources/terminal/private-files';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function contents(): string
    {
        $names = [];

        foreach ($this->providers->all() as $provider) {
            $names = [
                ...$names,
                ...$provider->instructionFiles()->privateFiles,
            ];
        }

        sort($names);

        return implode("\n", $names)."\n";
    }
}
