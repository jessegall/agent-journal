<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Settings\Contracts\Settings;

/**
 * After how many tokens the context of an agent without a window is compacted, as its driver gets it at the start. It
 * gives that number alone, and 0 for a driver that chooses for itself; what the agent has used is not in it.
 */
final readonly class CompactionWindowReader
{
    /**
     * The setting for an agent nobody chose a window for.
     */
    public const string TOKENS = 'agents.headless_context_tokens';

    /**
     * What Claude Code itself chooses for its models of today.
     */
    public const int DEFAULT_TOKENS = 400_000;

    public function __construct(private Settings $settings) {}

    /**
     * The window chosen for the agent, or else the setting for a provider that must be told; 0 leaves it to the driver.
     */
    public function windowFor(AccountProvider $provider, int $chosen): int
    {
        if ($chosen > 0 || ! $provider->models()->needsCompactWindow()) {
            return $chosen;
        }

        return $this->settings->numberOf(self::TOKENS);
    }
}
