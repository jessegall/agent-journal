<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Parsing\Parsers;

use App\Engine\Shell\Lines\Lexing\Tokens\ArgumentToken;
use App\Engine\Shell\Lines\Lexing\Tokens\RedirectToken;
use App\Engine\Shell\Lines\Parsing\ParseCursor;
use App\Engine\Shell\Lines\Redirect;

/**
 * Parses a redirect: its operator and the argument it redirects to.
 */
final readonly class RedirectParser
{
    /**
     * Parses the redirect at the cursor, refusing the line when it has no target.
     */
    public function parse(ParseCursor $cursor): Redirect
    {
        /**
         * @var RedirectToken $operator
         */
        $operator = $cursor->next();

        if (! $cursor->isAtArgument()) {
            $cursor->refuse('A redirect needs a target.');
        }

        /**
         * @var ArgumentToken $target
         */
        $target = $cursor->next();
        $operatorSpan = $operator->span();
        $span = $operatorSpan->through($target->span());

        return new Redirect($operator->type, $operator->descriptor, $target->argument, $span, $operator->hereDocument);
    }
}
