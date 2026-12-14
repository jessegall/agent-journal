<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Who wrote an entry of a chat, as its head shows them: their name, their initials and, for an agent, its driver's mark.
 */
#[TypeScript]
final class ChatAuthorData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $initials
     * @param  Option<DriverMarkData>  $mark
     */
    public function __construct(
        public readonly string $name,
        public readonly string $initials,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $mark,
    ) {}

    /**
     * An agent, shown with its driver's mark.
     */
    public static function ofAgent(string $name, DriverMarkData $mark): self
    {
        $initials = self::initialsOf($name);

        return new self($name, $initials, new Some($mark));
    }

    /**
     * A user, shown with their initials.
     */
    public static function ofUser(string $name): self
    {
        $initials = self::initialsOf($name);

        return new self($name, $initials, None::create());
    }

    /**
     * The journal itself, for an entry no agent or user wrote.
     */
    public static function journal(): self
    {
        return self::ofUser(__('chat.author.journal_name'));
    }

    /**
     * The first letters of the name's first two words, in capitals.
     */
    private static function initialsOf(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $firstTwo = array_slice($words, 0, 2);
        $letters = array_map(self::firstLetterOf(...), $firstTwo);

        return strtoupper(implode('', $letters));
    }

    /**
     * The first letter of a word.
     */
    private static function firstLetterOf(string $word): string
    {
        return mb_substr($word, 0, 1);
    }
}
