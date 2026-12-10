<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BreakLongConditions;

final class Conditions
{
    public function holds(): bool
    {
        $someVeryLongConditionName = true;
        $anotherVeryLongConditionName = true;
        $yetAnotherVeryLongConditionName = true;
        $lastCondition = true;

        // A long comment that mentions && and || and goes on and on past the limit of one hundred and twenty characters wide.
        if ($someVeryLongConditionName
            && $anotherVeryLongConditionName
            && $yetAnotherVeryLongConditionName
            && $lastCondition) {
            return true;
        }

        return $someVeryLongConditionName;
    }

    public function chain(object $builder): mixed
    {
        $result = $builder->alpha('some argument')
            ->bravo('another argument')
            ->charlie('third argument')
            ->delta('the last');

        return $result;
    }
}
