<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BlankStrings;

use App\Engine\Options\Option;
use Illuminate\Http\Response;

/**
 * A gate that reads a name a visitor may leave out and answers without a body.
 */
final class Gate
{
    /**
     * The visitor's name; none when they gave none.
     *
     * @return Option<string>
     */
    public function nameOf(string $given): Option
    {
        return Option::fromValue($given, '');
    }

    /**
     * The answer to a visitor who may not pass.
     */
    public function refusal(): Response
    {
        return new Response('', Response::HTTP_FORBIDDEN);
    }
}
