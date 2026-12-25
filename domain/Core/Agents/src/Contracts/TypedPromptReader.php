<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Drivers\HookCall;
use Domain\Core\Agents\Messages;
use Illuminate\Container\Attributes\Bind;

/**
 * Separates what a user typed in a terminal from what the journal or the driver itself put there.
 */
#[Bind(Messages\TypedPromptReader::class)]
interface TypedPromptReader
{
    /**
     * Whether a user typed the prompt: it is not empty, the journal's own or the driver's own feedback.
     */
    public function isTyped(string $prompt, string $actorId): bool;

    /**
     * The prompts the used tool has the agent's driver send itself later, which nobody types.
     *
     * @param  HookCall  $call
     * @param  string  $actorId
     * @return list<string>
     */
    public function scheduledBy(HookCall $call, string $actorId): array;
}
