<?php

declare(strict_types=1);

namespace Domain\Projects\Files;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Http\TerminalMenus\Contracts\PregeneratedFile;
use Override;

/**
 * The names of every driver's private project files, one to a line, as each provider names its own; the scripts read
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
        return 'domain/Projects/resources/terminal/private-files';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function contents(): string
    {
        $names = [];

        foreach ($this->providers->all() as $provider) {
            $names = [...$names, ...$provider->files()->instructionFiles()->privateFiles];
        }

        sort($names);

        return implode("\n", $names)."\n";
    }
}
