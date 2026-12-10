<?php

declare(strict_types=1);

namespace App\Http\Data;

use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One record as the reader beside its list shows it: its title, a line under it, its fields, a body of text and
 * titled sections of lines. Built from its title with the `with` methods, each giving a new reader.
 */
#[TypeScript]
final class RecordReaderData extends Data
{
    /**
     * @param  list<ReaderFieldData>  $fields
     * @param  list<ReaderSectionData>  $sections
     */
    public function __construct(
        public readonly string $title,
        public readonly string|Optional $subtitle = new Optional(),
        #[DataCollectionOf(ReaderFieldData::class)]
        public readonly array $fields = [],
        public readonly string|Optional $body = new Optional(),
        #[DataCollectionOf(ReaderSectionData::class)]
        public readonly array $sections = [],
    ) {}

    /**
     * A reader of the record with this title and nothing else yet.
     */
    public static function titled(string $title): self
    {
        return new self($title);
    }

    /**
     * The reader with a line under its title.
     */
    public function withSubtitle(string $subtitle): self
    {
        return clone ($this, ['subtitle' => $subtitle]);
    }

    /**
     * The reader with one more labelled value.
     */
    public function withField(string $label, string $value): self
    {
        $field = ReaderFieldData::from(['label' => $label, 'value' => $value]);

        return $this->withAppended('fields', $field);
    }

    /**
     * The reader with one more labelled value when the record has it.
     *
     * @param  Option<string>  $value
     */
    public function withFieldWhenSet(string $label, Option $value): self
    {
        $reader = $this;

        foreach ($value as $set) {
            $reader = $reader->withField($label, $set);
        }

        return $reader;
    }

    /**
     * The reader with its body of text.
     */
    public function withBody(string $body): self
    {
        return clone ($this, ['body' => $body]);
    }

    /**
     * The reader with one more titled section of lines.
     *
     * @param  list<ReaderLineData>  $lines
     */
    public function withSection(string $title, array $lines): self
    {
        $section = ReaderSectionData::from(['title' => $title, 'lines' => $lines]);

        return $this->withAppended('sections', $section);
    }

    /**
     * The reader with one more item at the end of one of its lists.
     */
    private function withAppended(string $list, Data $item): self
    {
        return clone ($this, [$list => [...$this->{$list}, $item]]);
    }
}
