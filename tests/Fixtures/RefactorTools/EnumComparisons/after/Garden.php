<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnumComparisons;

final class Garden
{
    public const string NAME = 'garden';

    public function isWarm(Season $season, Season|null $planted, string $name): bool
    {
        $isSummer = $season->is(Season::Summer);
        $isNotWinter = $season->isNot(Season::Winter);
        $isMild = $season->isOneOf(Season::Spring, Season::Summer);
        $isHarsh = $season->isNotOneOf(Season::Winter);
        $wasPlantedInSpring = Season::Spring->is($planted);
        $isOwnName = $name === self::NAME;
        $isNextNotAutumn = Season::Autumn->isNot($this->next()?->season);

        return $isSummer && $isNotWinter && $isMild && ! $isHarsh && $wasPlantedInSpring && $isOwnName && $isNextNotAutumn;
    }

    public function next(): Garden|null
    {
        return null;
    }
}
