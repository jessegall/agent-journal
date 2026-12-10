<?php

declare(strict_types=1);

namespace App\Processes\Grammar;

use App\Http\Dtos\Redirect;
use App\Processes\Grammar\Unparsed\UnparsedSubstitutionWord;

/**
 * A redirect read up to its substitutions: the redirect itself, and the word whose substitutions are read next.
 *
 * @deprecated
 */
final readonly class RedirectProgress
{
    public function __construct(public Redirect $redirect, public UnparsedSubstitutionWord $substitutions) {}
}
