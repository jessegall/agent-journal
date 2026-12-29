<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Actions\Contracts\ActionOffer;
use App\Http\Enums\IconStatus;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Support\RecordNumberWriter;
use App\Http\Support\SafeMarkdown;
use Carbon\CarbonImmutable;
use Closure;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One record as the reader beside its list shows it: its icon, its title, the lines around it, its facts beside its
 * number, its menu, notices, fields, body and sections, each section in the main column or the facts column beside it.
 * Built from its title with the `with` methods, each giving a new reader, in a domain subclass's from<Model>() method.
 */
#[TypeScript]
class RecordReaderData extends JournalData implements ActionOffer, Contextual
{
    /**
     * @param  string  $title
     * @param  Icon|ExtensionIcon|Optional  $icon
     * @param  string|Optional  $meta
     * @param  string|Optional  $subtitle
     * @param  list<string>  $facts
     * @param  Option<MenuReferenceData>  $contextMenu
     * @param  Option<MenuData>  $menu
     * @param  Option<string>  $bodyMarkdown
     * @param  list<ReaderFieldData>  $fields
     * @param  list<ReaderSettingData>  $settings
     * @param  list<ReaderPillData>  $pills  what stands beside the settings with actions of its own
     * @param  string|Optional  $body
     * @param  string|Optional  $bodyHtml
     * @param  list<TextBlockData>  $textBlocks
     * @param  list<ReaderSectionData>  $sections
     * @param  list<ReaderSectionData>  $factSections
     * @param  list<ReaderNoticeData>  $notices
     * @param  ReaderOutlineData|Optional  $outline
     * @param  string|Optional  $emptyText
     * @param  string|Optional  $foldedFacts  the title the facts fold under, below the main column
     * @param  IconStatus|Optional  $iconStatus
     * @param  ReaderStateData|Optional  $state
     * @param  string|Optional  $bodyTitle  the title the body stands under; a body without one stands alone
     * @param  ReaderSectionData|Optional  $leadingSection  the section that stands before the body, such as a result
     * @param  bool  $hasFoldedBody
     * @param  ReaderTextPartData|Optional  $textPart  what a domain draws over the body and lists beside the facts
     * @param  ReaderSectionPartData|Optional  $sectionPart  the section a domain adds right below the body
     * @param  Option<BadgeData>  $badge
     * @param  list<string>|Optional  $titleLine  the labels of the fields a small reader names under the title
     * @param  list<ReaderTitleExtensionData>|Optional  $titleExtensions  what the domains add to the line under the title
     * @param  Option<string>  $image  the address of the picture in the place of the icon
     */
    public function __construct(
        public readonly string $title,
        public readonly Icon|ExtensionIcon|Optional $icon = new Optional(),
        public readonly string|Optional $meta = new Optional(),
        public readonly string|Optional $subtitle = new Optional(),
        public readonly array $facts = [],
        public readonly Option $contextMenu = new None(),
        public readonly Option $menu = new None(),
        #[Hidden]
        public readonly Option $bodyMarkdown = new None(),
        #[DataCollectionOf(ReaderFieldData::class)]
        public readonly array $fields = [],
        #[DataCollectionOf(ReaderSettingData::class)]
        public readonly array $settings = [],
        #[DataCollectionOf(ReaderPillData::class)]
        public readonly array $pills = [],
        public readonly string|Optional $body = new Optional(),
        public readonly string|Optional $bodyHtml = new Optional(),
        #[DataCollectionOf(TextBlockData::class)]
        public readonly array $textBlocks = [],
        #[DataCollectionOf(ReaderSectionData::class)]
        public readonly array $sections = [],
        #[DataCollectionOf(ReaderSectionData::class)]
        public readonly array $factSections = [],
        #[DataCollectionOf(ReaderNoticeData::class)]
        public readonly array $notices = [],
        public readonly ReaderOutlineData|Optional $outline = new Optional(),
        public readonly string|Optional $emptyText = new Optional(),
        public readonly string|Optional $foldedFacts = new Optional(),
        public readonly IconStatus|Optional $iconStatus = new Optional(),
        public readonly ReaderStateData|Optional $state = new Optional(),
        public readonly string|Optional $bodyTitle = new Optional(),
        public readonly ReaderSectionData|Optional $leadingSection = new Optional(),
        public readonly bool $hasFoldedBody = false,
        public readonly ReaderTextPartData|Optional $textPart = new Optional(),
        public readonly ReaderSectionPartData|Optional $sectionPart = new Optional(),
        public readonly Option $badge = new None(),
        public readonly array|Optional $titleLine = new Optional(),
        #[DataCollectionOf(ReaderTitleExtensionData::class)]
        public readonly array|Optional $titleExtensions = new Optional(),
        public readonly Option $image = new None(),
    ) {}

    /**
     * {@inheritDoc}
     *
     * A setting without a value to choose is left out.
     */
    #[Override]
    public function offering(Closure $isOffered): static
    {
        $settings = array_map(
            static fn (ReaderSettingData $setting): ReaderSettingData => $setting->offering($isOffered),
            $this->settings,
        );

        $notices = array_map(
            static fn (ReaderNoticeData $notice): ReaderNoticeData => $notice->offering($isOffered),
            $this->notices,
        );

        return clone ($this, [
            'settings' => ReaderSettingData::withChoices($settings),
            'sections' => self::sectionsOffering($this->sections, $isOffered),
            'factSections' => self::sectionsOffering($this->factSections, $isOffered),
            'notices' => $notices,
        ]);
    }

    /**
     * The sections, each line with only the action that is offered.
     *
     * @param  list<ReaderSectionData>  $sections
     * @param  Closure(PageActionData): bool  $isOffered
     * @return list<ReaderSectionData>
     */
    private static function sectionsOffering(array $sections, Closure $isOffered): array
    {
        return array_map(
            static fn (ReaderSectionData $section): ReaderSectionData => $section->offering($isOffered),
            $sections,
        );
    }

    /**
     * A reader of the record with this title and nothing else yet.
     */
    public static function titled(string $title): static
    {
        return static::from(['title' => $title]);
    }

    /**
     * A reader of a record with a status: its title, the icon of its kind with the status, and the line with its number.
     */
    public static function ofStatus(
        string $title,
        Icon|ExtensionIcon $icon,
        IconStatus $status,
        string $meta,
    ): static {
        return static::titled($title)->withIcon($icon, $status)->withMeta($meta);
    }

    /**
     * The reader with the icon of its kind of record, shown before its title, and the record's state when it has one.
     */
    public function withIcon(Icon|ExtensionIcon $icon, IconStatus|Optional $state = new Optional()): static
    {
        return clone ($this, [
            'icon' => $icon,
            'iconStatus' => $state,
        ]);
    }

    /**
     * The reader with a picture in the place of its icon, such as the icon of a service.
     *
     * @param  Option<string>  $image
     * @return static
     */
    public function withImage(Option $image): static
    {
        return clone ($this, ['image' => $image]);
    }

    /**
     * The reader with the state of its record as a badge under its title.
     */
    public function withState(ReaderStateData $state): static
    {
        return clone ($this, ['state' => $state]);
    }

    /**
     * The reader with its body under a title.
     */
    public function withBodyTitle(string $title): static
    {
        return clone ($this, ['bodyTitle' => $title]);
    }

    /**
     * The reader showing only the start of a long text until a user opens the rest, for one with more to see below it.
     */
    public function withFoldedBody(): static
    {
        return clone ($this, ['hasFoldedBody' => true]);
    }

    /**
     * The reader with a line above its title, such as the record's number.
     */
    public function withMeta(string $meta): static
    {
        return clone ($this, ['meta' => $meta]);
    }

    /**
     * The reader with one more short fact beside its number, such as who works on it.
     */
    public function withFact(string $fact): static
    {
        return clone ($this, ['facts' => [...$this->facts, $fact]]);
    }

    /**
     * The reader with the menu of what can be done with its record, and the reference that opens it again; none for a
     * menu no list opens.
     *
     * @param  Option<MenuReferenceData>|MenuReferenceData  $reference
     * @param  MenuData  $menu
     * @return static
     */
    public function withContextMenu(Option|MenuReferenceData $reference, MenuData $menu): static
    {
        return clone ($this, [
            'contextMenu' => Option::ensure($reference),
            'menu' => new Some($menu),
        ]);
    }

    /**
     * The reader with the menu of its record, which is read when it opens.
     */
    public function withMenuReference(MenuReferenceData $reference): static
    {
        return clone ($this, ['contextMenu' => new Some($reference)]);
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
        return $this->withFieldOf($label, $value);
    }

    /**
     * The reader with settings drawn as dropdowns above its labelled values.
     *
     * @param  list<ReaderSettingData>  $settings
     * @return static
     */
    public function withSettings(array $settings): static
    {
        return clone ($this, ['settings' => $settings]);
    }

    /**
     * The reader with what stands beside its settings with actions of its own.
     *
     * @param  list<ReaderPillData>  $pills
     * @return static
     */
    public function withPills(array $pills): static
    {
        return clone ($this, ['pills' => [...$this->pills, ...$pills]]);
    }

    /**
     * The reader with one more notice at the top of its page.
     */
    public function withNotice(ReaderNoticeData $notice): static
    {
        return $this->withAppended('notices', $notice);
    }

    /**
     * The reader with the action in front of its menu's leading actions, which its header draws as buttons.
     */
    public function withLeadingAction(PageActionData $action): static
    {
        return clone ($this, [
            'menu' => $this->menu->map(static fn (MenuData $menu): MenuData => $menu->withLeadingAction($action)),
        ]);
    }

    /**
     * The reader with one more labelled value that a button copies.
     */
    public function withCopyableField(string $label, string $value): static
    {
        return $this->withFieldOf($label, $value, ['isCopyable' => true]);
    }

    /**
     * The reader with one more labelled value that opens the page it names.
     */
    public function withLinkedField(string $label, string $value, string $href): static
    {
        return $this->withFieldOf($label, $value, ['href' => $href]);
    }

    /**
     * The reader with one more labelled time, shown in the viewer's own time zone.
     */
    public function withTimeField(string $label, CarbonImmutable $time): static
    {
        return $this->withFieldOf($label, $time->toAtomString(), ['isTime' => true]);
    }

    /**
     * The reader naming only the fields with these labels where it is small, in the line under its title.
     *
     * @param  list<string>  $labels
     * @return static
     */
    public function withTitleLine(array $labels): static
    {
        return clone ($this, ['titleLine' => $labels]);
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
     * The reader with what a domain draws over its body and lists beside its facts.
     */
    public function withTextPart(ReaderTextPartData $part): static
    {
        return clone ($this, ['textPart' => $part]);
    }

    /**
     * The reader with what the domains add to the line under its title.
     *
     * @param  list<ReaderTitleExtensionData>  $extensions
     * @return static
     */
    public function withTitleExtensions(array $extensions): static
    {
        if ($extensions === []) {
            return $this;
        }

        return clone ($this, ['titleExtensions' => $extensions]);
    }

    /**
     * The reader with the section a domain adds right below its body.
     */
    public function withSectionPart(ReaderSectionPartData $part): static
    {
        return clone ($this, ['sectionPart' => $part]);
    }

    /**
     * The reader with the one line its main column shows when it holds nothing else.
     */
    public function withEmptyText(string $emptyText): static
    {
        return clone ($this, ['emptyText' => $emptyText]);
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

        return clone ($this, [
            'bodyHtml' => $html,
            'bodyMarkdown' => new Some($markdown),
        ]);
    }

    /**
     * The reader with a body of Markdown when there is one; as it is when there is none.
     *
     * @param  Option<string>  $markdown
     * @return static
     */
    public function withMarkdownBodyWhenSet(Option $markdown): static
    {
        return $markdown->map($this->withMarkdownBody(...))->getOrElse($this);
    }

    /**
     * The reader with the line under its title when there is one; as it is when there is none.
     *
     * @param  Option<string>  $subtitle
     * @return static
     */
    public function withSubtitleWhenSet(Option $subtitle): static
    {
        return $subtitle->map($this->withSubtitle(...))->getOrElse($this);
    }

    /**
     * The reader with the headings of its Markdown body under the title, each a link to its place; unchanged for a
     * body without headings.
     */
    public function withOutline(string $title): static
    {
        if ($this->bodyMarkdown->isEmpty()) {
            return $this;
        }

        $entries = SafeMarkdown::outlineOf($this->bodyMarkdown->get());

        if ($entries === []) {
            return $this;
        }

        return clone ($this, ['outline' => ReaderOutlineData::from([
            'title' => $title,
            'entries' => $entries,
        ])]);
    }

    /**
     * The reader with each record its texts name by an id shown by its number, linked to its page, and its body in parts,
     * each code block of it named by the record of the reader.
     */
    public function withNamedRecords(RecordNumberWriter $numbers, RecordReference $reference): static
    {
        $changes = ['sections' => array_map(
            static fn (ReaderSectionData $section): ReaderSectionData => $section->withNamedRecords($numbers),
            $this->sections,
        )];

        if (is_string($this->body)) {
            $changes['body'] = $numbers->textOf($this->body);
        }

        if ($this->leadingSection instanceof ReaderSectionData) {
            $changes['leadingSection'] = $this->leadingSection->withNamedRecords($numbers);
        }

        $named = clone ($this, $changes);

        return $this->bodyMarkdown
            ->map(static fn (string $markdown): static => $named->withShownBody($numbers->textOf($markdown), $reference))
            ->getOrElse($named);
    }

    /**
     * The reader with the Markdown its body shows, in parts when it holds code.
     */
    private function withShownBody(string $markdown, RecordReference $reference): static
    {
        return clone ($this, [
            'bodyHtml' => SafeMarkdown::htmlOf($markdown),
            'textBlocks' => TextBlockData::listOf($markdown, $reference->toText()),
        ]);
    }

    /**
     * The reader with one more titled section of lines in its main column.
     *
     * @param  string  $title
     * @param  list<ReaderLineData>  $lines
     * @return static
     */
    public function withSection(string $title, array $lines): static
    {
        $section = ReaderSectionData::from([
            'title' => $title,
            'lines' => $lines,
        ]);

        return $this->withSectionData($section);
    }

    /**
     * The reader with a titled section of one text before its body, or as it is when there is no text.
     *
     * @param  string  $title
     * @param  Option<string>  $text
     * @return static
     */
    public function withLeadingSectionWhenSet(string $title, Option $text): static
    {
        foreach ($text as $line) {
            $section = ReaderSectionData::from([
                'title' => $title,
                'lines' => [ReaderLineData::from(['text' => $line])],
            ]);

            return clone ($this, ['leadingSection' => $section]);
        }

        return $this;
    }

    /**
     * The reader with one more titled section in its main column, or as it is when there is no line.
     *
     * @param  string  $title
     * @param  list<ReaderLineData>  $lines
     * @return static
     */
    public function withSectionWhenSet(string $title, array $lines): static
    {
        if ($lines === []) {
            return $this;
        }

        return $this->withSection($title, $lines);
    }

    /**
     * The reader with one more titled section of lines in its main column, with how many lines it holds beside its title.
     *
     * @param  string  $title
     * @param  list<ReaderLineData>  $lines
     * @return static
     */
    public function withCountedSection(string $title, array $lines): static
    {
        return $this->withSectionData(ReaderSectionData::counted($title, $lines));
    }

    /**
     * The reader with one more section in its main column.
     */
    public function withSectionData(ReaderSectionData $section): static
    {
        return $this->withAppended('sections', $section);
    }

    /**
     * The reader with one more titled section of lines in the facts column beside the main one.
     *
     * @param  string  $title
     * @param  list<ReaderLineData>  $lines
     * @return static
     */
    public function withFactSection(string $title, array $lines): static
    {
        $section = ReaderSectionData::from([
            'title' => $title,
            'lines' => $lines,
        ]);

        return $this->withAppended('factSections', $section);
    }

    /**
     * The reader with its fields and fact sections below the main column, folded under the title until a user opens them.
     */
    public function withFoldedFacts(string $title): static
    {
        return clone ($this, ['foldedFacts' => $title]);
    }

    /**
     * The reader with one more item at the end of one of its lists.
     */
    private function withAppended(string $list, Data $item): static
    {
        return clone ($this, [$list => [...$this->{$list}, $item]]);
    }

    /**
     * The reader with one more labelled value, drawn as its traits say.
     *
     * @param  string  $label
     * @param  string  $value
     * @param  array{isCopyable?: true, isTime?: true, href?: string}  $traits
     * @return static
     */
    private function withFieldOf(string $label, string $value, array $traits = []): static
    {
        $field = ReaderFieldData::from([
            'label' => $label,
            'value' => $value,
            ...$traits,
        ]);

        return $this->withAppended('fields', $field);
    }
}
