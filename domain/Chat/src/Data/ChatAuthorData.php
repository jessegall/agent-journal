<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Actors\Dto\ActorOrigin;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Who wrote an entry of a chat, as its head shows them: their name, their initials, for an agent its driver's mark, and
 * whether a person wrote it, whose words stand in a bubble.
 */
#[TypeScript]
final class ChatAuthorData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $initials
     * @param  Option<DriverMarkData>  $mark
     * @param  bool  $isPerson
     * @param  Option<string>  $journalName  the other journal they write from; none for whoever is of this one
     */
    public function __construct(
        public readonly string $name,
        public readonly string $initials,
        public readonly Option $mark,
        public readonly bool $isPerson,
        public readonly Option $journalName = new None(),
    ) {}

    /**
     * An agent, shown with its driver's mark.
     */
    public static function ofAgent(string $name, DriverMarkData $mark): self
    {
        $initials = self::initialsOf($name);

        return new self($name, $initials, new Some($mark), false);
    }

    /**
     * A user, shown with their initials.
     */
    public static function ofUser(string $name): self
    {
        $initials = self::initialsOf($name);

        return new self($name, $initials, None::create(), true);
    }

    /**
     * Someone who takes part from another journal, a person or an agent of theirs.
     */
    public static function ofOutsider(string $name, ActorOrigin $origin): self
    {
        $initials = self::initialsOf($name);

        return new self($name, $initials, None::create(), ! $origin->isAgent, new Some($origin->journalName));
    }

    /**
     * Whoever is no user or agent any more, such as a deleted agent, by the name it had.
     */
    public static function ofName(string $name): self
    {
        return new self($name, self::initialsOf($name), None::create(), false);
    }

    /**
     * The journal itself, for a message it wrote and for an entry nobody did.
     */
    public static function journal(): self
    {
        $name = __('chat.author.journal_name');

        return new self($name, self::initialsOf($name), None::create(), false);
    }

    /**
     * The first letters of the name's first two words, in capitals.
     */
    private static function initialsOf(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $firstTwo = array_slice($words, 0, 2);
        $letters = array_map(self::firstLetterOf(...), $firstTwo);

        return strtoupper(implode($letters));
    }

    /**
     * The first letter of a word.
     */
    private static function firstLetterOf(string $word): string
    {
        return mb_substr($word, 0, 1);
    }
}
