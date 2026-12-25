<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\ActorDriverReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts;
use Override;

/**
 * Separates what a user typed in a terminal from what the journal or the driver itself put there.
 */
final readonly class TypedPromptReader implements Contracts\TypedPromptReader
{
    public function __construct(private ActorDriverReader $drivers, private ActorResolver $actors) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isTyped(string $prompt, string $actorId): bool
    {
        if (Option::fromValue($prompt)->isEmpty() || JournalPrompt::isGiven($prompt)) {
            return false;
        }

        return $this->drivers->providerOf($this->actors->actorOf($actorId))
            ->filter(
                static fn (AccountProvider $provider): bool => $provider->hookProtocol()::isDriverFeedback($prompt),
            )
            ->isEmpty();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function scheduledBy(HookCall $call, string $actorId): array
    {
        $toolName = $call->toolName->getOrElse('');

        return $this->drivers->providerOf($this->actors->actorOf($actorId))
            ->map(static fn (AccountProvider $provider): array => $provider->hookProtocol()::scheduledPromptsOf(
                $toolName,
                $call->payload,
            ))
            ->getOrElse([]);
    }
}
