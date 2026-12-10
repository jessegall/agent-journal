<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar;

use App\Deprecated\Http\Dtos\Redirect;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedSubstitutionWord;

/**
 * A redirect read up to its substitutions: the redirect itself, and the word whose substitutions are read next.
 *
 * @deprecated
 */
final readonly class RedirectProgress
{
    public function __construct(public Redirect $redirect, public UnparsedSubstitutionWord $substitutions) {}
}
