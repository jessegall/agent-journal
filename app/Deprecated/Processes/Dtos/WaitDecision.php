<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Shell\Enums\WaitPolicy;
use Spatie\LaravelData\Dto;

/**
 * Whether an admitted command may go on past the foreground deadline, and, when it may not, the first segment or syntax
 * that keeps it in the foreground: its node in the tree and why.
 *
 * @deprecated
 */
final class WaitDecision extends Dto
{
    private function __construct(
        public readonly WaitPolicy $policy,
        public readonly int|null $vetoNode,
        public readonly string $vetoReason,
    ) {}

    public static function timed(): self
    {
        return new self(WaitPolicy::Timed, null, '');
    }

    /**
     * Kept in the foreground by the node at this place, for the reason given, such as rule:core.git.push@1.
     */
    public static function heldBy(int $node, string $reason): self
    {
        return new self(WaitPolicy::Foreground, $node, $reason);
    }

    /**
     * Kept in the foreground because no agent's tool call asked for it, such as a run the journal starts itself.
     */
    public static function outsideAgentCall(): self
    {
        return new self(WaitPolicy::Foreground, null, 'admission:outside-agent-call');
    }

    public function isTimed(): bool
    {
        return $this->policy === WaitPolicy::Timed;
    }
}
