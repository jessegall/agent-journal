<?php

declare(strict_types=1);

namespace Domain\Scripts\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Scripts\Language\ScriptSyntaxError;

/**
 * A script refused, with the refusal code a caller answers by.
 */
final class ScriptRefused extends DomainRefusal
{
    /**
     * The refusal for a source with mistakes, naming each on a line of its own.
     *
     * @param  non-empty-list<ScriptSyntaxError>  $problems
     * @return self
     */
    public static function syntax(array $problems): self
    {
        $messages = array_map(static fn (ScriptSyntaxError $problem): string => $problem->getMessage(), $problems);

        return new self('script.syntax', implode("\n", $messages), 'source');
    }
}
