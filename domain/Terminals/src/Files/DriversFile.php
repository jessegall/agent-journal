<?php

declare(strict_types=1);

namespace Domain\Terminals\Files;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Http\TerminalMenus\Contracts\PregeneratedFile;
use Override;

/**
 * The programs that run agents, one to a line with its provider, its name and its installer, for the journal command to
 * see which of them a machine has.
 */
final readonly class DriversFile implements PregeneratedFile
{
    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function path(): string
    {
        return 'domain/Terminals/resources/terminal/drivers';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function contents(): string
    {
        return implode("\n", array_map(self::lineOf(...), array_values($this->providers->all())))."\n";
    }

    /**
     * The provider's line: its key, the name of its program and the address of its installer.
     */
    public static function lineOf(AccountProvider $provider): string
    {
        $key = $provider->key();
        $executable = $provider->executableName();

        return "{$key} {$executable} {$provider->installerAddress()}";
    }
}
