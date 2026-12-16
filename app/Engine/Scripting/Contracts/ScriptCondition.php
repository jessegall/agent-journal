<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

/**
 * What every condition of a script has: the words it is written with, and what they mean.
 */
interface ScriptCondition
{
    /**
     * The words, such as STARTS and WITH; the first is the one others may share.
     *
     * @return non-empty-list<string>
     */
    public static function words(): array;

    /**
     * What the condition checks, in one sentence for the writer of a script.
     */
    public function help(): string;
}
