<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The journal's answer to a hook call, with its reason, the context lines the driver reads with it and who may read
 * those lines.
 */
final readonly class HookResponse
{
    /**
     * @param  HookDecision  $decision
     * @param  Option<string>  $reason
     * @param  Option<string>  $shellCommand  the line the requested shell tool runs in place of the one asked for
     * @param  Option<string>  $context  the lines the driver reads with the answer; none when there are none
     * @param  bool  $isRepeated  whether the call got this answer before, and is only sent again
     * @param  bool  $isReadOnly  whether the requested shell line is proven to leave every file as it is
     */
    public function __construct(
        public HookDecision $decision,
        public Option $reason = new None(),
        public Option $shellCommand = new None(),
        public Option $context = new None(),
        public bool $isRepeated = false,
        public bool $isReadOnly = false,
    ) {}

    /**
     * Why the call is refused; none for an answer that lets it through.
     *
     * @return Option<string>
     */
    public function refusal(): Option
    {
        return $this->reason->filter(fn (): bool => $this->decision->is(HookDecision::Deny));
    }

    /**
     * An answer that neither allows nor denies, with no lines for the driver to read.
     */
    public static function neutral(): self
    {
        return new self(HookDecision::Neutral);
    }
}
