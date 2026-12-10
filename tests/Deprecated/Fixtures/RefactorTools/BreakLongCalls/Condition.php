<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BreakLongCalls;

final class Condition
{
    public function holds(): bool
    {
        $someVeryLongConditionName = true;
        $anotherVeryLongConditionName = true;
        $yetAnotherVeryLongConditionName = true;
        $lastCondition = true;

        if ($someVeryLongConditionName && $anotherVeryLongConditionName && $yetAnotherVeryLongConditionName && $lastCondition) {
            return true;
        }

        return false;
    }
}
