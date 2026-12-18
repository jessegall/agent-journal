<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChoiceChains;

/**
 * A lamp whose labels and status are picked by chains of yes-or-no answers, each returning its own fixed value: a
 * state that wants an enum and a match.
 */
final class Lamp
{
    public function __construct(
        private bool $isBroken,
        private bool $isOn,
    ) {}

    /**
     * What the lamp says while it rests.
     */
    public static function restingLabelOf(bool $isStarting, bool $isOffline): string
    {
        if ($isStarting) {
            return __('lamps.starting');
        }

        if ($isOffline) {
            return __('lamps.offline');
        }

        return __('lamps.idle');
    }

    /**
     * The lamp's label.
     */
    public function label(): string
    {
        if ($this->isBroken) {
            return 'broken';
        } elseif ($this->isWarm()) {
            return 'warm';
        } else {
            return 'cold';
        }
    }

    /**
     * The lamp's status.
     */
    public function status(): LampStatus
    {
        return $this->isBroken ? LampStatus::Broken : ($this->isOn ? LampStatus::Lit : LampStatus::Dark);
    }

    /**
     * Whether the lamp is warm.
     */
    private function isWarm(): bool
    {
        return $this->isOn && ! $this->isBroken;
    }
}
