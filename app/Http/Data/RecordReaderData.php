<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Enums\StateTone;
use App\Http\Support\SafeMarkdown;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One record as the reader beside its list shows it: a line above its title, its title, a line under it, its state,
 * its actions with the forms they open, its fields, a body of text and titled sections of lines. Built from its title
 * with the `with` methods, each giving a new reader.
 */
#[TypeScript]
final class RecordReaderData extends JournalData
{
    /**
     * @param  list<ReaderFieldData>  $fields
     * @param  list<ReaderSectionData>  $sections
     * @param  list<PageActionData>  $primaryActions
     * @param  list<PageActionData>  $secondaryActions
     * @param  list<CreationFormData>  $forms
     */
    public function __construct(
        public readonly string $title,
        public readonly string|Optional $meta = new Optional(),
        public readonly string|Optional $subtitle = new Optional(),
        public readonly ReaderStateData|Optional $state = new Optional(),
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $primaryActions = [],
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $secondaryActions = [],
        #[DataCollectionOf(CreationFormData::class)]
        public readonly array $forms = [],
        #[DataCollectionOf(ReaderFieldData::class)]
        public readonly array $fields = [],
        public readonly string|Optional $body = new Optional(),
        public readonly string|Optional $bodyHtml = new Optional(),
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
     * The reader with a line above its title, such as the record's number.
     */
    public function withMeta(string $meta): self
    {
        return clone ($this, ['meta' => $meta]);
    }

    /**
     * The reader with the record's state as a badge.
     */
    public function withState(string $label, StateTone $tone): self
    {
        $state = ReaderStateData::from(['label' => $label, 'tone' => $tone]);

        return clone ($this, ['state' => $state]);
    }

    /**
     * The reader with one more leading action, opening its form.
     */
    public function withPrimaryFormAction(string $label, CreationFormData $form): self
    {
        $action = PageActionData::dialog($label, $form->dialog);

        return $this->withAppended('primaryActions', $action)->withAppended('forms', $form);
    }

    /**
     * The reader with one more plain action, opening its form.
     */
    public function withSecondaryFormAction(string $label, CreationFormData $form): self
    {
        $action = PageActionData::dialog($label, $form->dialog);

        return $this->withAppended('secondaryActions', $action)->withAppended('forms', $form);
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
     * @return self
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
     * The reader with a body of Markdown, drawn as safe HTML.
     */
    public function withMarkdownBody(string $markdown): self
    {
        $html = SafeMarkdown::htmlOf($markdown);

        return clone ($this, ['bodyHtml' => $html]);
    }

    /**
     * The reader with one more titled section of lines.
     *
     * @param  list<ReaderLineData>  $lines
     * @return self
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
