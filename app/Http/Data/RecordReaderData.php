<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\Contextual;
use App\Engine\Data\JournalData;
use App\Http\Enums\StateTone;
use App\Http\Menus\Data\MenuData;
use App\Http\Support\SafeMarkdown;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One record as the reader beside its list shows it: its title, the lines around it, its state, its menu, fields, body
 * and sections. Built from its title with the `with` methods, each giving a new reader, in a domain subclass's
 * from<Model>() method.
 */
#[TypeScript]
class RecordReaderData extends JournalData implements Contextual
{
    /**
     * @param  string  $title
     * @param  string|Optional  $meta
     * @param  string|Optional  $subtitle
     * @param  ReaderStateData|Optional  $state
     * @param  string|null  $contextMenu
     * @param  MenuData|null  $menu
     * @param  string|null  $bodyMarkdown
     * @param  list<ReaderFieldData>  $fields
     * @param  string|Optional  $body
     * @param  string|Optional  $bodyHtml
     * @param  list<ReaderSectionData>  $sections
     * @param  list<TextBlockData>  $textBlocks
     */
    public function __construct(
        public readonly string $title,
        public readonly string|Optional $meta = new Optional(),
        public readonly string|Optional $subtitle = new Optional(),
        public readonly ReaderStateData|Optional $state = new Optional(),
        public readonly string|null $contextMenu = null,
        public readonly MenuData|null $menu = null,
        #[Hidden]
        public readonly string|null $bodyMarkdown = null,
        #[DataCollectionOf(ReaderFieldData::class)]
        public readonly array $fields = [],
        public readonly string|Optional $body = new Optional(),
        public readonly string|Optional $bodyHtml = new Optional(),
        #[DataCollectionOf(TextBlockData::class)]
        public readonly array $textBlocks = [],
        #[DataCollectionOf(ReaderSectionData::class)]
        public readonly array $sections = [],
    ) {}

    /**
     * A reader of the record with this title and nothing else yet.
     */
    public static function titled(string $title): static
    {
        return static::from(['title' => $title]);
    }

    /**
     * The reader with a line above its title, such as the record's number.
     */
    public function withMeta(string $meta): static
    {
        return clone ($this, ['meta' => $meta]);
    }

    /**
     * The reader with the record's state as a badge.
     */
    public function withState(string $label, StateTone $tone): static
    {
        $state = ReaderStateData::from(['label' => $label, 'tone' => $tone]);

        return clone ($this, ['state' => $state]);
    }

    /**
     * The reader with the menu of what can be done with its record, and the mark that opens it again; no mark for a menu
     * no list opens.
     */
    public function withContextMenu(string|null $mark, MenuData $menu): static
    {
        return clone ($this, ['contextMenu' => $mark, 'menu' => $menu]);
    }

    /**
     * The reader with a line under its title.
     */
    public function withSubtitle(string $subtitle): static
    {
        return clone ($this, ['subtitle' => $subtitle]);
    }

    /**
     * The reader with one more labelled value.
     */
    public function withField(string $label, string $value): static
    {
        $field = ReaderFieldData::from(['label' => $label, 'value' => $value]);

        return $this->withAppended('fields', $field);
    }

    /**
     * The reader with one more labelled value that a button copies.
     */
    public function withCopyableField(string $label, string $value): static
    {
        $field = ReaderFieldData::from(['label' => $label, 'value' => $value, 'isCopyable' => true]);

        return $this->withAppended('fields', $field);
    }

    /**
     * The reader with one more labelled value when the record has it.
     *
     * @param  string  $label
     * @param  Option<string>  $value
     * @return static
     */
    public function withFieldWhenSet(string $label, Option $value): static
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
    public function withBody(string $body): static
    {
        return clone ($this, ['body' => $body]);
    }

    /**
     * The reader with a body of Markdown, drawn as safe HTML.
     */
    public function withMarkdownBody(string $markdown): static
    {
        $html = SafeMarkdown::htmlOf($markdown);

        return clone ($this, ['bodyHtml' => $html, 'bodyMarkdown' => $markdown]);
    }

    /**
     * The reader with its body in parts, each code block of it named by the record the reference text names.
     */
    public function withTextBlocksOf(string $reference): static
    {
        if ($this->bodyMarkdown === null) {
            return $this;
        }

        return clone ($this, ['textBlocks' => TextBlockData::listOf($this->bodyMarkdown, $reference)]);
    }

    /**
     * The reader with one more titled section of lines.
     *
     * @param  string  $title
     * @param  list<ReaderLineData>  $lines
     * @return static
     */
    public function withSection(string $title, array $lines): static
    {
        $section = ReaderSectionData::from(['title' => $title, 'lines' => $lines]);

        return $this->withAppended('sections', $section);
    }

    /**
     * The reader with one more item at the end of one of its lists.
     */
    private function withAppended(string $list, Data $item): static
    {
        return clone ($this, [$list => [...$this->{$list}, $item]]);
    }
}
