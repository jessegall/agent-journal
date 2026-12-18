<?php

declare(strict_types=1);

namespace Tests\Fixtures\GuessedStatuses;

/**
 * The bar of a lamp's page, whose label is guessed from the lamps and the power, and whose short label from the lamps
 * and the shades; a label read from one fact, a filter, a source joined with a given value and a value only handed on
 * guess nothing.
 */
final readonly class LampBarResolver
{
    public function __construct(
        private LampsApi $lamps,
        private PowerStore $power,
        private ShadeReader $shades,
        private string $room,
    ) {}

    /**
     * The label of the bar.
     */
    public function label(string $lampId): string
    {
        return self::labelOf($this->isGlowing($lampId), $this->isShaded());
    }

    /**
     * The short label of the bar.
     */
    public function shortLabel(string $lampId): string
    {
        $isHidden = $this->shades->isDrawn($this->room) && $this->lamps->isDimmed($lampId);

        if ($isHidden) {
            return __('lamps.bar.hidden');
        }

        return __('lamps.bar.shown');
    }

    /**
     * The state of the lamp, read from one fact.
     */
    public function stateLabel(string $lampId): string
    {
        return $this->lamps->isLit($lampId) ? __('lamps.bar.lit') : __('lamps.bar.dark');
    }

    /**
     * The lamps that shine bright.
     *
     * @param  list<string>  $lampIds
     * @return list<string>
     */
    public function brightLamps(array $lampIds): array
    {
        return array_values(array_filter($lampIds, $this->isBright(...)));
    }

    /**
     * The label of a note, from one source and a given value.
     */
    public function noteLabel(string $lampId, bool $isNight): string
    {
        $isNoted = $this->lamps->isLit($lampId) && $isNight;

        if ($isNoted) {
            return __('lamps.bar.noted');
        }

        return __('lamps.bar.plain');
    }

    /**
     * The flags of the lamp, handed on.
     *
     * @return array<string, bool>
     */
    public function flags(string $lampId): array
    {
        return [
            'isReady' => $this->isReady($lampId),
        ];
    }

    /**
     * Whether the lamp glows: lit, with power.
     */
    private function isGlowing(string $lampId): bool
    {
        return $this->lamps->isLit($lampId) && $this->hasPower($lampId);
    }

    /**
     * Whether the room's shades are drawn.
     */
    private function isShaded(): bool
    {
        return $this->shades->isDrawn($this->room);
    }

    /**
     * Whether the lamp has power.
     */
    private function hasPower(string $lampId): bool
    {
        return $this->power->isOn($lampId);
    }

    /**
     * Whether the lamp shines bright.
     */
    private function isBright(string $lampId): bool
    {
        return $this->lamps->isLit($lampId) && $this->power->isOn($lampId);
    }

    /**
     * Whether the lamp is ready.
     */
    private function isReady(string $lampId): bool
    {
        return $this->lamps->isLit($lampId) || $this->power->isSaving($lampId);
    }

    /**
     * The label for a lamp that glows or is shaded.
     */
    private static function labelOf(bool $isGlowing, bool $isShaded): string
    {
        if ($isGlowing) {
            return __('lamps.bar.glowing');
        }

        if ($isShaded) {
            return __('lamps.bar.shaded');
        }

        return __('lamps.bar.off');
    }
}
