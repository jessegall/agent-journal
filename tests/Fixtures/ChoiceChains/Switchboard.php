<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChoiceChains;

use RuntimeException;

/**
 * A switchboard whose chains of ifs hold no state: guards that throw or return early, comparisons of one value with
 * constants, one subject asked several ways, two values, numbers, repeated values and values worked out.
 */
final class Switchboard
{
    public function __construct(
        private bool $isBroken,
        private bool $isOn,
        private bool $isReady,
        private bool $hasAccess,
        private LampStatus $status,
        private string $name,
    ) {}

    /**
     * How bright it shines, after the guards.
     */
    public function brightness(): int|null
    {
        if ($this->isBroken) {
            throw new RuntimeException('broken');
        }

        if ($this->isReady) {
            return null;
        }

        return 100;
    }

    /**
     * Whether it may be switched.
     */
    public function canSwitch(): bool
    {
        if ($this->isBroken) {
            return false;
        }

        if ($this->hasAccess) {
            return true;
        }

        return false;
    }

    /**
     * Why it refuses, as a key, from guards on negated answers.
     */
    public function refusal(): string
    {
        if (! $this->isReady) {
            return 'switchboard.not_ready';
        }

        if (! $this->hasAccess) {
            return 'switchboard.denied';
        }

        return 'switchboard.allowed';
    }

    /**
     * The label of its status, one value compared with constants.
     */
    public function statusLabel(): string
    {
        if ($this->status->is(LampStatus::Broken)) {
            return 'broken';
        }

        if ($this->status->is(LampStatus::Lit)) {
            return 'lit';
        }

        return 'dark';
    }

    /**
     * The label of its name, one value compared with texts.
     */
    public function nameLabel(): string
    {
        if ($this->name === 'desk') {
            return 'Desk lamp';
        }

        if ($this->name === 'floor') {
            return 'Floor lamp';
        }

        return 'Lamp';
    }

    /**
     * The word for its status, one subject asked several ways.
     */
    public function statusWord(): string
    {
        if ($this->status->isBroken()) {
            return 'broken';
        }

        if ($this->status->isLit()) {
            return 'lit';
        }

        return 'dark';
    }

    /**
     * The label of its switch, two values.
     */
    public function switchLabel(): string
    {
        if ($this->isOn) {
            return 'on';
        }

        return 'off';
    }

    /**
     * Its mood, a value repeated.
     */
    public function mood(): string
    {
        if ($this->isBroken) {
            return 'off';
        }

        if ($this->isOn) {
            return 'on';
        }

        return 'off';
    }

    /**
     * Its title, values worked out.
     */
    public function title(): string
    {
        if ($this->isBroken) {
            return $this->name.' (broken)';
        }

        if ($this->isOn) {
            return strtoupper($this->name);
        }

        return $this->name;
    }

    /**
     * The order of two switchboards, numbers.
     */
    public static function compare(self $first, self $second): int
    {
        if ($first->isOn) {
            return -1;
        }

        if ($second->isOn) {
            return 1;
        }

        return 0;
    }

    /**
     * Its sign, a ternary of a short ternary.
     */
    public function sign(): string
    {
        return $this->isOn ? 'on' : ($this->name ?: 'unnamed');
    }
}
