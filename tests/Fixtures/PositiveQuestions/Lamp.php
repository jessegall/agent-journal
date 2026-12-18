<?php

declare(strict_types=1);

namespace Tests\Fixtures\PositiveQuestions;

use App\Engine\Options\Option;

/**
 * A lamp with questions under negative names whose whole body is a negation, and questions that are no such thing: a
 * positive name, a body that does more and a protected method.
 */
final class Lamp
{
    public function __construct(
        private LampParts $parts,
        private bool $lit,
        private bool $online,
    ) {}

    /**
     * The lamp's label.
     */
    public function label(): string
    {
        if ($this->isOff() || $this->isUnlit()) {
            return 'dark';
        }

        return $this->hasNoBulb() ? 'empty' : 'lit';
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
     * Whether it is valid.
     */
    public function isValid(): bool
    {
        return ! $this->parts->hasErrors();
    }

    /**
     * Whether the socket is offline.
     *
     * @param  Option<LampParts>  $socket
     * @return bool
     */
    public function isSocketDown(Option $socket): bool
    {
        return $this->isOffline($socket);
    }

    /**
     * Whether it is not ready.
     */
    protected function isNotReady(): bool
    {
        return ! $this->parts->isReady();
    }

    /**
     * Whether the lamp is off.
     */
    private function isOff(): bool
    {
        return ! $this->parts->isOn();
    }

    /**
     * Whether the lamp is unlit.
     */
    private function isUnlit(): bool
    {
        return ! $this->isLit();
    }

    /**
     * Whether the lamp has no bulb.
     */
    private function hasNoBulb(): bool
    {
        return ! $this->parts->hasBulb();
    }

    /**
     * Whether the socket is offline.
     *
     * @param  Option<LampParts>  $socket
     * @return bool
     */
    private function isOffline(Option $socket): bool
    {
        return $socket->filterNot($this->isOnline(...))->isDefined();
    }

    /**
     * Whether the socket is online.
     */
    private function isOnline(LampParts $socket): bool
    {
        return $socket->isOn() && $this->online;
    }

    /**
     * Whether it is dark.
     */
    private function isDark(): bool
    {
        return ! $this->parts->isBright();
    }

    /**
     * Whether it is not empty.
     */
    private function isNotEmpty(): bool
    {
        return $this->lit && ! $this->online;
    }
}
