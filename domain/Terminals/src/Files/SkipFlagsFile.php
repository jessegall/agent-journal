<?php

declare(strict_types=1);

namespace Domain\Terminals\Files;

use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Http\TerminalMenus\Contracts\PregeneratedFile;
use Override;

/**
 * The flags that skip a program's permission prompts, one to a line, as each provider names its own; the launcher reads
 * a typed flag of any program as the switch to skip them.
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
        return 'domain/Terminals/resources/terminal/skip-flags';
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
