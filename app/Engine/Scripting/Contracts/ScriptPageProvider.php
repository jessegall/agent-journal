<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

/**
 * A domain that gives scripts pages to open with REDIRECT.
 */
interface ScriptPageProvider
{
    /**
     * The pages, each a class.
     *
     * @return list<class-string<ScriptPage>>
     */
    public function scriptPages(): array;
}
