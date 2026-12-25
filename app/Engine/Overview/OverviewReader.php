<?php

declare(strict_types=1);

namespace App\Engine\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\Dto\OverviewText;
use App\Engine\Overview\Enums\ShorteningTurn;

/**
 * Puts together what an agent has to know when it starts or lost its context: the sections of every domain.
 */
final readonly class OverviewReader
{
    /**
     * How long a whole overview may be. Every driver gives its agent an answer of this size in one piece: 42,000 bytes
     * came whole through Codex, and 49,000 through Claude Code, which keeps back what is over 50,000 characters.
     */
    public const int BYTES_LIMIT = 32_000;

    /**
     * What stands between two texts of an overview.
     */
    public const string SEPARATOR = "\n\n";

    public function __construct(private Journal $journal) {}

    /**
     * The sections that hold something for the actor, each under its heading, with their lists as short as it takes to
     * stay within the limit.
     *
     * @param  Actor  $actor
     * @param  list<string>  $otherTexts  what the same overview holds beside the sections
     * @return list<string>
     */
    public function textsFor(Actor $actor, array $otherTexts = []): array
    {
        $texts = $this->journal->extensions()
            ->implementing(OverviewSection::class)
            ->gather(self::textsOf(?, $actor));

        foreach (ShorteningTurn::cases() as $turn) {
            foreach ($texts as $position => $text) {
                $excess = self::bytesOf([...self::written($texts), ...$otherTexts]) - self::BYTES_LIMIT;

                $texts[$position] = $text->shortenedBy($turn, $excess);
            }
        }

        return self::written($texts);
    }

    /**
     * The text of the section; none when it holds nothing for the actor.
     *
     * @param  OverviewSection  $section
     * @param  Actor  $actor
     * @return list<OverviewText>
     */
    private static function textsOf(OverviewSection $section, Actor $actor): array
    {
        $text = OverviewText::of($section, $actor);

        if ($text->isEmpty()) {
            return [];
        }

        return [$text];
    }

    /**
     * The sections as they are read.
     *
     * @param  list<OverviewText>  $texts
     * @return list<string>
     */
    private static function written(array $texts): array
    {
        return array_map(static fn (OverviewText $text): string => $text->text(), $texts);
    }

    /**
     * How long the texts are in one overview.
     *
     * @param  list<string>  $texts
     * @return int
     */
    private static function bytesOf(array $texts): int
    {
        return strlen(implode(self::SEPARATOR, $texts));
    }
}
