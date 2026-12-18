<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandBuiltValues;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Data\JournalDto;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * A label's text and colour.
 */
final class LabelData extends JournalData
{
    public function __construct(public readonly string $text, public readonly string $colour = 'grey') {}

    /**
     * A red label, built inside its own class.
     */
    public static function red(string $text): self
    {
        return new self($text, 'red');
    }
}

/**
 * A label that may have a note, read through a cast.
 */
final class NotedLabelData extends JournalData
{
    /**
     * @param  Option<string>  $note
     */
    public function __construct(
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $note,
    ) {}
}

/**
 * Makes labels.
 */
final class LabelMaker
{
    /**
     * The labels it makes, by hand and otherwise.
     *
     * @return list<object>
     */
    public function labels(Option $note): array
    {
        return [
            LabelData::from(['text' => 'Urgent', 'colour' => 'red']),
            LabelData::from(['text' => 'Later']),
            new NotedLabelData($note),
            new \ArrayObject([]),
        ];
    }
}

/**
 * A shelf whose label is grey unless it is given one.
 */
final readonly class LabelledShelf
{
    public function __construct(public LabelData $label = new LabelData('Unsorted')) {}

    /**
     * The size the shelf asks for, which never leaves the server.
     */
    public function size(): ShelfSize
    {
        return new ShelfSize(3);
    }
}

/**
 * The size of a shelf.
 */
final class ShelfSize extends JournalDto
{
    public function __construct(public readonly int $width) {}
}
