<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Files;

use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Http\TerminalMenus\Contracts\PregeneratedFile;
use Override;

/**
 * The flags that skip a program's permission questions, one to a line, as each provider names its own; the launcher
 * reads a typed flag of any program as the switch to skip them.
 */
final readonly class SkipFlagsFile implements PregeneratedFile
{
    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function path(): string
    {
        return 'resources/terminal/skip-flags';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function contents(): string
    {
        $flags = [];

        foreach ($this->providers->all() as $provider) {
            foreach ($provider->skipPermissionsFlag() as $flag) {
                $flags[] = $flag;
            }
        }

        sort($flags);

        return implode("\n", $flags)."\n";
    }
}
