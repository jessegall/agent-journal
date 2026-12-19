<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnumComparisons;

use App\Engine\Options\Option;
final class Garden
{
    public const string NAME = 'garden';

    public function isWarm(Season $season, Season|null $planted, string $name): bool
    {
        $isSummer = $season->is(Season::Summer);
        $isNotWinter = $season->isNot(Season::Winter);
        $isMild = $season->isOneOf(Season::Spring, Season::Summer);
        $isHarsh = $season->isNotOneOf(Season::Winter);
        $wasPlantedInSpring = Option::fromValue($planted)->select(Season::Spring)->isDefined();
        $isOwnName = $name === self::NAME;
        $isNextNotAutumn = Option::fromValue($this->next()?->season)->select(Season::Autumn)->isEmpty();

        return $isSummer && $isNotWinter && $isMild && ! $isHarsh && $wasPlantedInSpring && $isOwnName && $isNextNotAutumn;
    }

    public function next(): Garden|null
    {
        return null;
    }
}
