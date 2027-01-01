<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnumComparisons;

final class Pond
{
    /**
     * @var array<string, Pond>
     */
    public array $ponds = [];

    public Season|null $frozen = null;

    public Season $current = Season::Summer;

    public function isBusy(string $id): bool
    {
        $season = $this->ponds[$id]->current ?? null;

        return $season?->is(Season::Summer) === true;
    }

    public function isFrozen(Pond|null $pond): bool
    {
        if ($pond?->current?->is(Season::Winter)) {
            return true;
        }

        if (!$this->frozen?->is(Season::Winter)) {
            return false;
        }

        $isLate = $this->frozen?->isOneOf(Season::Winter, Season::Autumn) === true;
        $isEarly = $this->frozen?->isOneOf(Season::Spring) !== true;
        $isNow = $this->current->is(Season::Winter);

        return $isLate && $isEarly && $isNow;
    }

    public function isUnsure(array $seasons): bool
    {
        return $seasons[0] === Season::Summer;
    }
}
