<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\PositiveQuestions;

use Closure;
use Tests\Fixtures\PositiveQuestions\LampParts;

/**
 * A lamp whose private negative questions take their positive names, their calls turned around; a public one, one
 * whose positive name is taken and one handed on as a callable stay as they are.
 */
final class Lamp
{
    public function __construct(
        private LampParts $parts,
        private bool $lit,
    ) {}

    /**
     * The lamp's label.
     */
    public function label(): string
    {
        if ($this->isOff()) {
            return 'dark';
        }

        return ! $this->hasNoBulb() ? 'lit' : 'empty';
    }

    /**
     * Whether any of the lamps is off.
     *
     * @param  list<self>  $lamps
     * @return bool
     */
    public function isAnyOff(array $lamps): bool
    {
        return array_any($lamps, fn (self $lamp): bool => $this->isOff() || ! self::isEmpty($lamp));
    }

    /**
     * Whether it shines.
     */
    public function isShining(): bool
    {
        return ! $this->isOff() && $this->lit;
    }

    /**
     * Whether it is lit.
     */
    public function isLit(): bool
    {
        return $this->lit;
    }

    /**
     * Whether its shade hides it.
     */
    public function isHidden(): bool
    {
        return ! $this->parts->isVisible();
    }

    /**
     * The check whether it is unplugged.
     */
    public function unpluggedCheck(): Closure
    {
        return $this->isUnplugged(...);
    }

    /**
     * Whether the lamp is off.
     */
    private function isOff(): bool
    {
        return ! $this->parts->isOn();
    }

    /**
     * Whether the lamp has no bulb.
     */
    private function hasNoBulb(): bool
    {
        return ! $this->parts->hasBulb();
    }

    /**
     * Whether the lamp is unlit.
     */
    private function isUnlit(): bool
    {
        return ! $this->isLit();
    }

    /**
     * Whether the lamp is unplugged.
     */
    private function isUnplugged(): bool
    {
        return ! $this->parts->isPlugged();
    }

    /**
     * Whether the lamp holds no bulb.
     */
    private static function isEmpty(self $lamp): bool
    {
        return $lamp->hasNoBulb();
    }
}
