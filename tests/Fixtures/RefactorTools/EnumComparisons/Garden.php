<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnumComparisons;

final class Garden
{
    public const string NAME = 'garden';

    public function isWarm(Season $season, Season|null $planted, string $name): bool
    {
        $isSummer = $season === Season::Summer;
        $isNotWinter = Season::Winter !== $season;
        $isMild = in_array($season, [Season::Spring, Season::Summer], true);
        $isHarsh = ! in_array($season, [Season::Winter], true);
        $wasPlantedInSpring = $planted === Season::Spring;
        $isOwnName = $name === self::NAME;
        $isNextNotAutumn = $this->next()?->season !== Season::Autumn;

        return $isSummer && $isNotWinter && $isMild && ! $isHarsh && $wasPlantedInSpring && $isOwnName && $isNextNotAutumn;
    }

    public function next(): Garden|null
    {
        return null;
    }
}
