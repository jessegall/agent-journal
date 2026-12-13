<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

/**
 * A domain that adds comparisons and questions about one value to the script language.
 */
interface ScriptComparisonProvider
{
    /**
     * The domain's comparisons and questions about one value.
     *
     * @return list<class-string<ScriptCondition>>
     */
    public function scriptComparisons(): array;
}
