<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp;

use App\Engine\Drivers\CleanUp\Contracts\CleanUpReason;
use App\Engine\Drivers\CleanUp\Exceptions\CleanUpRefused;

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
}
