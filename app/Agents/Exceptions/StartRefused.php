<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Drivers\DriverKey;
use App\Sessions\Exceptions\ProfileRetired;
use App\Sessions\Support\StartProfileKey;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use App\Support\Exceptions\Concerns\ThrowsLater;
use RuntimeException;
use Throwable;

/**
 * A start that cannot go ahead now, such as a project with no connected folder: the user who asked is told why.
 */
final class StartRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    /**
     * @use ThrowsLater<StartRefused>
     */
    use ThrowsLater;

    public static function accountOfAnotherOwner(string $accountId): self
    {
        return new self("An agent starts a child only on the account and driver its own session runs on, not on account {$accountId}.");
    }

    public static function containerUnavailable(Throwable $failure): self
    {
        return new self($failure->getMessage(), previous: $failure);
    }

    public static function keptDriverUnavailable(string $reason): self
    {
        return new self("The kept driver could not take the turn: {$reason}.");
    }

    public static function keptDriverLost(Throwable $lost): self
    {
        return new self("The kept driver could not take the turn: {$lost->getMessage()}.", previous: $lost);
    }

    public static function foreignContainer(string $name): self
    {
        $message = "Another container holds the name {$name} that this turn reserved: it is left as it is, remove it, then retry.";

        return new self($message);
    }

    public static function changedContainer(string $name): self
    {
        $message = "The container {$name} no longer matches this turn's reserved start. Start the turn again.";

        return new self($message);
    }

    public static function dispatchSetOff(string $agent): self
    {
        return new self("{$agent} may not start or dispatch other agents: its dispatch is set off.");
    }

    public static function agentCallerRequired(): self
    {
        return new self('Only an agent dispatches a subagent: it becomes the child of the agent that asks.');
    }

    public static function profileOnlyForSubagents(StartProfileKey $profileKey): self
    {
        return new self("The profile {$profileKey} runs only as a subagent, so the owner cannot start it.");
    }

    public static function accountOfOtherDriver(string $account, string $driver): self
    {
        return new self("The account {$account} is not an account of {$driver}.");
    }

    public static function forRetiredProfile(ProfileRetired $retired): self
    {
        return new self($retired->getMessage(), previous: $retired);
    }

    public static function retiredStartRevision(StartProfileKey $profile, int $revision): self
    {
        return new self("Revision {$revision} of the profile {$profile} was retired, so it starts no session.");
    }

    public static function withoutFrozenPolicy(string $sessionId): self
    {
        return new self("Session {$sessionId} started before its policy was frozen, so it takes no turn: start it fresh.");
    }

    public static function notRunning(string $agent): self
    {
        return new self("{$agent} runs no session: start it first.");
    }

    public static function projectNotServed(string $label): self
    {
        return new self("No folder of {$label} is connected right now.");
    }

    /**
     * A folder that is connected but runs agents only in its own terminal, while the start must run in a container.
     */
    public static function containersNotServed(string $label): self
    {
        return new self("The folder of {$label} runs agents only in its own terminal: Docker is off on its machine "
            .'or was not allowed when it was connected.');
    }

    public static function projectChanging(string $agent): self
    {
        return new self("{$agent}'s project is changing. Wait for the change to finish or withdraw it.");
    }

    public static function importHostUnavailable(): self
    {
        return new self("The host that holds this project's files cannot run this start right now.");
    }

    public static function withoutRuntime(string $sessionId): self
    {
        return new self("The start of session {$sessionId} opened no runtime.");
    }

    public static function withoutHooks(DriverKey $driver): self
    {
        return new self("No domain supplies hooks for {$driver}, so it cannot be started under the journal.");
    }

    public static function withoutPredecessor(string $sessionId): self
    {
        return new self("No start of session {$sessionId} of this agent can be continued.");
    }

    public static function withoutAccountSettings(DriverKey $driver): self
    {
        return new self("No adapter prepares an account start of {$driver}, so it is not claimed.");
    }

    public static function withoutSignInMethod(DriverKey $driver): self
    {
        return new self("No sign-in method is named for this account start of {$driver}, so it is not claimed.");
    }

    public static function skillsUnsupported(DriverKey $driver): self
    {
        return new self("The journal cannot deliver skills to {$driver}, so it is not started.");
    }

    public static function forRetiredAgent(string $agentId, Throwable $previous): self
    {
        return new self("Agent {$agentId} does not exist or is retired, so it cannot be started.", 0, $previous);
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Unavailable;
    }
}
