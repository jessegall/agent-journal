<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\Contracts\ActionOffer;
use Closure;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the domains add to one part of a record's page. The browser draws it with what the record says of itself, so it
 * can be read again alone. Built from an empty one with the `with` methods, each giving a new one.
 */
#[TypeScript]
final class ReaderAdditionData extends JournalData implements ActionOffer
{
    /**
     * @param  list<ReaderFieldData>  $fields
     * @param  list<ReaderSectionData>  $sections
     * @param  list<ReaderPillData>  $pills
     * @param  list<PageActionData>  $leadingActions  what stands in front of the record's own leading actions
     * @param  string|Optional  $subtitle
     * @param  ReaderTextPartData|Optional  $textPart  what a domain draws over the body and lists beside the facts
     * @param  ReaderSectionPartData|Optional  $sectionPart  the section a domain adds right below the body
     */
    public function __construct(
        #[DataCollectionOf(ReaderFieldData::class)]
        public readonly array $fields = [],
        #[DataCollectionOf(ReaderSectionData::class)]
        public readonly array $sections = [],
        #[DataCollectionOf(ReaderPillData::class)]
        public readonly array $pills = [],
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $leadingActions = [],
        public readonly string|Optional $subtitle = new Optional(),
        public readonly ReaderTextPartData|Optional $textPart = new Optional(),
        public readonly ReaderSectionPartData|Optional $sectionPart = new Optional(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offering(Closure $isOffered): static
    {
        return clone ($this, ['sections' => array_map(
            static fn (ReaderSectionData $section): ReaderSectionData => $section->offering($isOffered),
            $this->sections,
        )]);
    }

    /**
     * The addition with one more labelled value.
     */
    public function withField(string $label, string $value): self
    {
        return $this->withFieldData(ReaderFieldData::from([
            'label' => $label,
            'value' => $value,
        ]));
    }

    /**
     * The addition with one more labelled value that opens the page it names.
     */
    public function withLinkedField(string $label, string $value, string $href): self
    {
        return $this->withFieldData(ReaderFieldData::from([
            'label' => $label,
            'value' => $value,
            'href' => $href,
        ]));
    }

    /**
     * The addition with the line under the title of the record.
     */
    public function withSubtitle(string $subtitle): self
    {
        return clone ($this, ['subtitle' => $subtitle]);
    }

    /**
     * The addition with one more titled section in the main column, or as it is when there is no line.
     *
     * @param  string  $title
     * @param  list<ReaderLineData>  $lines
     * @return self
     */
    public function withSectionWhenSet(string $title, array $lines): self
    {
        if ($lines === []) {
            return $this;
        }

        $section = ReaderSectionData::from([
            'title' => $title,
            'lines' => $lines,
        ]);

        return clone ($this, ['sections' => [...$this->sections, $section]]);
    }

    /**
     * The addition with what stands beside the settings with actions of its own.
     *
     * @param  list<ReaderPillData>  $pills
     * @return self
     */
    public function withPills(array $pills): self
    {
        return clone ($this, ['pills' => [...$this->pills, ...$pills]]);
    }

    /**
     * The addition with an action in front of the record's own leading actions.
     */
    public function withLeadingAction(PageActionData $action): self
    {
        return clone ($this, ['leadingActions' => [$action, ...$this->leadingActions]]);
    }

    /**
     * The addition with what a domain draws over the body and lists beside the facts.
     */
    public function withTextPart(ReaderTextPartData $part): self
    {
        return clone ($this, ['textPart' => $part]);
    }

    /**
     * The addition with the section a domain adds right below the body.
     */
    public function withSectionPart(ReaderSectionPartData $part): self
    {
        return clone ($this, ['sectionPart' => $part]);
    }

    /**
     * The addition with one more labelled value.
     */
    private function withFieldData(ReaderFieldData $field): self
    {
        return clone ($this, ['fields' => [...$this->fields, $field]]);
    }
}
