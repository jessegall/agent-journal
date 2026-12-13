<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

/**
 * A domain that adds words to the script language.
 */
interface ScriptKeywordProvider
{
    /**
     * The domain's words.
     *
     * @return list<class-string<ScriptKeyword>>
     */
    public function scriptKeywords(): array;
}
