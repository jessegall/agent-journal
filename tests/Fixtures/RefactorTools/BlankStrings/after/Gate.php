<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BlankStrings;

use App\Engine\Options\Option;
use Illuminate\Http\Response;
use App\Engine\Parsing\MatchRemover;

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
        return Option::fromValue($given);
    }

    /**
     * Whether the visitor's name and the guest's are the same.
     *
     * @param  Option<string>  $visitor
     * @param  Option<string>  $guest
     * @return bool
     */
    public function isGuest(Option $visitor, Option $guest, string $host): bool
    {
        return $visitor->isSameAs($guest) && !$visitor->isSameAs(Option::fromValue($host));
    }

    /**
     * The visitor's name without its digits.
     */
    public function lettersOf(string $name): string
    {
        return MatchRemover::remove('/\d/', $name);
    }

    /**
     * The guest list, one name to a line.
     *
     * @param  list<string>  $names
     * @return string
     */
    public function guestList(array $names): string
    {
        $linesPieces = [];

        foreach ($names as $name) {
            $linesPieces[] = "- {$name}\n";
        }
        $lines = implode($linesPieces);

        return "Guests:\n{$lines}";
    }

    /**
     * The answer to a visitor who may not pass.
     */
    public function refusal(): Response
    {
        return new Response(status: Response::HTTP_FORBIDDEN);
    }
}
