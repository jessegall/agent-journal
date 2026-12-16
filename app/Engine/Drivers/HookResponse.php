<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\States\ContextAccess;
use PhpOption\None;
use PhpOption\Option;

/**
 * The journal's answer to a hook call, with its reason, the context lines the program reads with it and who may read
 * those lines.
 */
final readonly class HookResponse
{
    /**
     * @param  HookDecision  $decision
     * @param  Option<string>  $reason
     * @param  string  $context
     * @param  Option<string>  $shellCommand  the line the requested shell tool runs in place of the one asked for
     * @param  ContextAccess  $access
     */
    public function __construct(
        public HookDecision $decision,
        public Option $reason,
        public string $context,
        public Option $shellCommand,
        public ContextAccess $access = new ContextAccess(),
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
     * An answer that neither allows nor denies, with the context lines the program reads.
     */
    public static function neutral(string $context = ''): self
    {
        return new self(HookDecision::Neutral, None::create(), $context, None::create());
    }
}
