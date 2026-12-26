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
     * The names of the values in which this response differs from the second.
     *
     * @param  self  $second
     * @return list<string>
     */
    public function differencesFrom(self $second): array
    {
        return array_keys([
            'decision' => $this->decision === $second->decision,
            'reason' => $this->reason->isSameAs($second->reason),
            'context' => $this->context->isSameAs($second->context),
        ], false, true);
    }

    /**
     * The response as plain values, as it is stored.
     *
     * @return array{decision: string, reason: string|null, shellCommand: string|null, context: string|null, isReadOnly: bool}
     */
    public function toValues(): array
    {
        return [
            'decision' => $this->decision->value,
            'reason' => Option::plainValueOf($this->reason),
            'shellCommand' => Option::plainValueOf($this->shellCommand),
            'context' => Option::plainValueOf($this->context),
            'isReadOnly' => $this->isReadOnly,
        ];
    }

    /**
     * The response the stored values hold.
     *
     * @param  array{decision: string, reason: string|null, shellCommand: string|null, context: string|null, isReadOnly?: bool}  $values
     * @param  bool  $isRepeated
     * @return self
     */
    public static function ofValues(array $values, bool $isRepeated = false): self
    {
        $decision = HookDecision::from($values['decision']);
        $reason = Option::fromValue($values['reason']);
        $shellCommand = Option::fromValue($values['shellCommand']);
        $context = Option::fromValue($values['context']);
        $isReadOnly = Option::fromArraysValue($values, 'isReadOnly')->getOrElse(false);

        return new self($decision, $reason, $shellCommand, $context, $isRepeated, $isReadOnly);
    }

    /**
     * An answer that neither allows nor denies, with no lines for the driver to read.
     */
    public static function neutral(): self
    {
        return new self(HookDecision::Neutral);
    }
}
