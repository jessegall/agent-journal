<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp;

use App\Engine\Drivers\CleanUp\Contracts\CleanUpReason;
use App\Engine\Drivers\CleanUp\Exceptions\CleanUpRefused;

/**
 * Whether an agent can be cleaned up: yes, or no with every reason.
 */
final readonly class CleanUpAnswer
{
    /**
     * @param  list<CleanUpReason>  $reasons
     */
    public function __construct(public array $reasons = []) {}

    /**
     * Whether nothing keeps the agent.
     */
    public function isYes(): bool
    {
        return $this->reasons === [];
    }

    /**
     * The same answer after the reasons, which come first.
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
    public function assertYes(): void
    {
        if (! $this->isYes()) {
            throw CleanUpRefused::because($this);
        }
    }
}
