<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Data\CommandData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * A provider login to start: whose login it is, and the name the account takes once connected.
 */
final class StartAccountLoginData extends CommandData
{
    public function __construct(
        public readonly AccountProvider $provider,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(AccountProvider $provider): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The value with only its provider given.
     */
    public static function fromClaudeAccountProvider(ClaudeAccountProvider $provider): self
    {
        return self::new($provider);
    }

    /**
     * The value with only its provider given.
     */
    public static function fromCodexAccountProvider(CodexAccountProvider $provider): self
    {
        return self::new($provider);
    }
}
