<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp;

use App\Engine\Drivers\CleanUp\Contracts\CleanUpReason;
use App\Engine\Drivers\CleanUp\Contracts\CopyReason;
use App\Engine\Drivers\CleanUp\Exceptions\CleanUpRefused;
use App\Engine\Drivers\CleanUp\Reasons\CopyUnread;

/**
 * Whether an agent can be cleaned up, with every reason that keeps it.
 */
final readonly class CleanUpStatus
{
    /**
     * @param  list<CleanUpReason>  $reasons
     */
    public function __construct(public array $reasons = []) {}

    /**
     * Whether nothing keeps the agent.
     */
    public function isFree(): bool
    {
        return $this->reasons === [];
    }

    /**
     * Whether all that keeps the agent is that nobody looked at its copy.
     */
    public function awaitsOnlyALook(): bool
    {
        return ! $this->isFree() && $this->hasOnly(CopyUnread::class);
    }

    /**
     * Whether something keeps the agent, and all of it was found in its copy.
     */
    public function isKeptByCopyAlone(): bool
    {
        return ! $this->isFree() && $this->hasOnly(CopyReason::class);
    }

    /**
     * The same status after the reasons, which come first.
     *
     * @param  list<CleanUpReason>  $reasons
     * @return self
     */
    public function after(array $reasons): self
    {
        return new self([...$reasons, ...$this->reasons]);
    }

    /**
     * Each reason in words.
     *
     * @return list<string>
     */
    public function texts(): array
    {
        return array_map(static fn (CleanUpReason $reason): string => $reason->text(), $this->reasons);
    }

    /**
     * Refuses the clean-up while something keeps the agent.
     *
     * @throws CleanUpRefused with every reason
     */
    public function assertFree(): void
    {
        if (! $this->isFree()) {
            throw CleanUpRefused::because($this);
        }
    }

    /**
     * Whether every reason is of the class.
     *
     * @param  class-string  $class
     * @return bool
     */
    private function hasOnly(string $class): bool
    {
        return array_all($this->reasons, static fn (CleanUpReason $reason): bool => $reason instanceof $class);
    }
}
