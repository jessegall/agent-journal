<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Wire;

use App\Http\Enums\Alignment;
use App\Http\Enums\Emphasis;
use App\Processes\Enums\DisclosureStatus;
use App\Processes\Enums\Tone;
use App\Support\Registry;
use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Contracts\Docking\ElementField;
use Domain\Chat\Enums\ConsoleStream;
use Domain\Chat\Enums\ElementType;
use Domain\Chat\Enums\StateMark;
use Domain\Chat\Exceptions\ElementMapInvalid;
use Domain\Chat\Support\Cards\Button;
use Domain\Chat\Support\Cards\ConsoleOutput;
use Domain\Chat\Support\Cards\CountedProgress;
use Domain\Chat\Support\Cards\Disclosure;
use Domain\Chat\Support\Cards\Duration;
use Domain\Chat\Support\Cards\Group;
use Domain\Chat\Support\Cards\IndeterminateProgress;
use Domain\Chat\Support\Cards\Inline;
use Domain\Chat\Support\Cards\MessagesExcerpt;
use Domain\Chat\Support\Cards\RichText;
use Domain\Chat\Support\Cards\Stack;
use Domain\Chat\Support\Cards\StateLabel;
use Domain\Chat\Support\Cards\Subtitle;
use Domain\Chat\Support\Wire\Fields\DataField;
use Domain\Chat\Support\Wire\Fields\DestinationField;
use Domain\Chat\Support\Wire\Fields\EnumField;
use Domain\Chat\Support\Wire\Fields\ExcerptField;
use Domain\Chat\Support\Wire\Fields\InstantField;
use Domain\Chat\Support\Wire\Fields\NumberField;
use Domain\Chat\Support\Wire\Fields\TextField;

/**
 * The one map from each element class to the literal type it is written as and its fields, read by the encoder and by
 * the TypeScript generator alike. Every element is mapped once; no owner adds one.
 */
final class ElementMap
{
    /**
     * @var Registry<ElementDescriptor>
     */
    private readonly Registry $descriptors;

    /**
     * @var Registry<ElementDescriptor>
     */
    private readonly Registry $byType;

    public function __construct()
    {
        $this->descriptors = Registry::once(
            ElementMapInvalid::unmappedClass(...),
            ElementMapInvalid::repeatedClass(...),
        );

        $this->byType = Registry::once(ElementMapInvalid::unmappedType(...), ElementMapInvalid::repeatedType(...));
    }

    public static function standard(): self
    {
        $map = new self();
        $label = TextField::named('label');

        $map->mapLayouts($label);
        $map->mapStatus($label);
        $map->mapContent($label);
        $map->assertEveryTypeMapped();

        return $map;
    }

    /**
     * @param  class-string<DockElement>  $class
     */
    public function element(string $class, ElementType $type, ElementField ...$fields): void
    {
        $descriptor = new ElementDescriptor($class, $type, array_values($fields));
        $this->byType->put($type->value, $descriptor);
        $this->descriptors->put($class, $descriptor);
    }

    public function descriptorOf(DockElement $element): ElementDescriptor
    {
        return $this->descriptors->get($element::class);
    }

    /**
     * @return list<ElementDescriptor>
     */
    public function descriptors(): array
    {
        return array_values($this->descriptors->all());
    }

    public function assertEveryTypeMapped(): void
    {
        foreach (ElementType::cases() as $type) {
            if (! $this->byType->has($type->value)) {
                throw ElementMapInvalid::unmappedType($type->value);
            }
        }
    }

    private function mapLayouts(TextField $label): void
    {
        $alignment = EnumField::named('alignment', Alignment::class);
        $title = TextField::named('title');
        $initial = EnumField::named('initial', DisclosureStatus::class);

        $this->element(Stack::class, ElementType::Stack);
        $this->element(Inline::class, ElementType::Inline, $alignment);
        $this->element(Group::class, ElementType::Group, $label);
        $this->element(Disclosure::class, ElementType::Disclosure, $title, $initial);
    }

    private function mapStatus(TextField $label): void
    {
        $text = TextField::named('text');
        $tone = EnumField::named('tone', Tone::class);
        $mark = EnumField::optional('mark', StateMark::class);
        $completed = NumberField::named('completed');
        $total = NumberField::named('total');
        $startedAt = InstantField::named('startedAt');
        $finishedAt = InstantField::optional('finishedAt');

        $this->element(Subtitle::class, ElementType::Subtitle, $text);
        $this->element(StateLabel::class, ElementType::StateLabel, $text, $tone, $mark);
        $this->element(CountedProgress::class, ElementType::CountedProgress, $completed, $total);
        $this->element(IndeterminateProgress::class, ElementType::IndeterminateProgress, $label);
        $this->element(Duration::class, ElementType::Duration, $startedAt, $finishedAt);
    }

    private function mapContent(TextField $label): void
    {
        $open = DestinationField::named('open');
        $stream = EnumField::named('stream', ConsoleStream::class);
        $blocks = DataField::named('blocks', ConsoleOutput::BLOCKS_TYPE);
        $earlier = DataField::named('earlier', ConsoleOutput::EARLIER_TYPE);
        $later = DataField::named('later', ConsoleOutput::LATER_TYPE);
        $messages = ExcerptField::named('messages');
        $emphasis = EnumField::named('emphasis', Emphasis::class);
        $target = DestinationField::named('target');
        $html = TextField::named('html');

        $this->element(ConsoleOutput::class, ElementType::ConsoleOutput, $stream, $blocks, $earlier, $later, $open);
        $this->element(MessagesExcerpt::class, ElementType::MessagesExcerpt, $messages, $open);
        $this->element(Button::class, ElementType::Button, $label, $emphasis, $target);
        $this->element(RichText::class, ElementType::RichText, $html);
    }
}
