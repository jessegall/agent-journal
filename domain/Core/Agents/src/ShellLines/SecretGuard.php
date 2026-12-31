<?php

declare(strict_types=1);

namespace Domain\Core\Agents\ShellLines;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Lines\Dto\ShellLine;

/**
 * Refuses a shell line whose program would get the token of a secret instead of its value.
 */
final readonly class SecretGuard
{
    public function __construct(private ShellLineRewriter $rewriter) {}

    /**
     * Why a line with the token of a secret must be refused: its program would get the token instead of the value.
     *
     * @param  string  $actorId
     * @param  HookCall  $call
     * @param  ShellLine  $line
     * @return Option<string>
     */
    public function refusalOf(string $actorId, HookCall $call, ShellLine $line): Option
    {
        if (! $line->hasTokens) {
            return new None();
        }

        if ($call->isNativeTool()) {
            return new Some(__('agents.prompts.secret_in_started_agent'));
        }

        // A process gets the value in all of its command, so there no token is left behind.
        if ($call->processCommand()->isDefined()) {
            return new None();
        }

        if (! $call->isUnrestricted() || ! $this->rewriter->isUsedFor($actorId)) {
            return new Some(__('agents.prompts.secret_in_process'));
        }

        if ($line->unfilledTokens === []) {
            return new None();
        }

        return new Some(__('agents.prompts.secret_not_filled', ['secrets' => implode(', ', $line->unfilledTokens)]));
    }
}
