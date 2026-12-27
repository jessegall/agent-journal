<?php

declare(strict_types=1);

namespace Domain\Terminals\Files;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Http\TerminalMenus\Contracts\PregeneratedFile;
use Override;

/**
 * The name of each driver's login file, one to a line, as each provider names its own; the terminal scripts read it
 * to find a folder that holds a login.
 */
final readonly class LoginFilesFile implements PregeneratedFile
{
    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function path(): string
    {
        return 'domain/Terminals/resources/terminal/login-files';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function contents(): string
    {
        $names = [];

        foreach ($this->providers->all() as $provider) {
            $names[] = $provider->signIn()->loginFile();
        }

        sort($names);

        return implode("\n", $names)."\n";
    }
}
