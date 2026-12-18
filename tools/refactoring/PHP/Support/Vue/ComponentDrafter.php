<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;
use Closure;
use Illuminate\Support\Str;
use Tests\Architecture\Support\StyleClassReader;
use Tests\Architecture\Support\VueAttribute;
use Tests\Architecture\Support\VueElement;
use Tests\Architecture\Support\VueText;
use Tools\Refactoring\PHP\Support\Exceptions\MarkupLeft;
use Tools\Refactoring\PHP\Support\SourceEdit;

/**
 * Works out the one component for markup that stands in several places. What is the same everywhere becomes the component; a
 * text, a bound value or the classes that differ become props, a listener an event it emits, and all else that differs
 * comes in through a slot and stays where it was.
 */
final readonly class ComponentDrafter
{
    /**
     * What a listener to a browser event hands on.
     */
    private const array EVENTS = [
        'click' => 'MouseEvent',
        'dblclick' => 'MouseEvent',
        'contextmenu' => 'MouseEvent',
        'pointerdown' => 'PointerEvent',
        'pointerup' => 'PointerEvent',
        'keydown' => 'KeyboardEvent',
        'keyup' => 'KeyboardEvent',
        'focus' => 'FocusEvent',
        'blur' => 'FocusEvent',
        'input' => 'Event',
        'change' => 'Event',
        'submit' => 'Event',
    ];

    /**
     * The booleans.
     */
    private const array BOOLEANS = [
        'disabled',
        'checked',
        'hidden',
        'readonly',
        'required',
        'open',
        'multiple',
        'autofocus',
    ];

    /**
     * The attributes of an element that a component hands to its own outer element by itself.
     */
    private const string HANDED_ON = '/^(?:data-|aria-|role$|id$|class$|style$|key$|title$|tabindex$)/';

    /**
     * The last words of a value that name a prop well by themselves.
     */
    private const array PROPERTY_NAMES = [
        'title',
        'label',
        'text',
        'line',
        'name',
        'hint',
        'count',
        'total',
        'percent',
    ];

    /**
     * The most values one inner component may take before it comes in through a slot instead.
     */
    private const int INNER_VALUE_LIMIT = 2;

    /**
     * @param  non-empty-list<MarkupOccurrence>  $occurrences
     * @param  Closure(string): Option<string>  $codeOf  the code of a file of the project, by its path from the project's
     *                                                   folder; none for a file that is not there
     */
    public function __construct(
        private array $occurrences,
        private Closure $codeOf,
    ) {}

    /**
     * The draft of the component.
     *
     * @return ComponentDraft
     *
     * @throws MarkupLeft
     */
    public function draft(): ComponentDraft
    {
        $roots = array_map(static fn (MarkupOccurrence $occurrence): VueElement => $occurrence->element, $this->occurrences);

        $this->assertOneTag($roots);

        foreach ($this->occurrences as $occurrence) {
            $this->assertMovable($occurrence);
        }

        $draft = $this->withRoot($roots, new ComponentDraft());

        return $this->withContent($roots, $draft)
            ?? throw MarkupLeft::because('what differs inside it cannot be told apart');
    }

    /**
     * @param  list<VueElement>  $roots
     *
     * @throws MarkupLeft
     */
    private function assertOneTag(array $roots): void
    {
        $tags = array_values(array_unique(array_map(static fn (VueElement $root): string => $root->tag, $roots)));

        if (count($tags) > 1) {
            throw MarkupLeft::because('the pieces start with another element: '.implode(' and ', $tags));
        }
    }

    /**
     * @param  MarkupOccurrence  $occurrence
     *
     * @throws MarkupLeft
     */
    private function assertMovable(MarkupOccurrence $occurrence): void
    {
        $element = $occurrence->element;
        $fixed = array_merge(...array_map(StyleClassReader::classesOf(...), $element->withDescendants()));

        if ($occurrence->file->styles($fixed)) {
            throw MarkupLeft::because("the style block of {$occurrence->file->path} styles one of its classes");
        }

        foreach ($element->attributes as $attribute) {
            $isSlot = str_starts_with($attribute->name, '#') || str_starts_with($attribute->name, 'v-slot');
            $isPlainModel = str_starts_with($attribute->name, 'v-model') && $element->isPlain();

            if ($isSlot || $isPlainModel || in_array($attribute->name, ['ref', ':ref', 'v-html', 'v-text'], true)) {
                throw MarkupLeft::because("{$attribute->name} on its outer element at {$occurrence->location()} cannot move to a component");
            }
        }

        if (in_array($element->tag, ['component', 'slot'], true)) {
            throw MarkupLeft::because("its outer element is a <{$element->tag}>");
        }
    }

    /**
     * The draft with the outer element: what is fixed and the same everywhere goes with it, the rest stays in each place and
     * reaches the element by itself, except a component's own props.
     *
     * @param  list<VueElement>  $roots
     * @param  ComponentDraft  $draft
     * @return ComponentDraft
     */
    private function withRoot(array $roots, ComponentDraft $draft): ComponentDraft
    {
        $first = $roots[0];
        $shared = self::sharedClasses($roots);
        $kept = [];
        $moved = [];

        foreach ($first->attributes as $attribute) {
            if ($attribute->name === 'class') {
                $kept[] = $shared === [] ? null : self::classAttribute($shared);

                continue;
            }

            $isSame = self::isSameEverywhere($attribute, $roots) && self::isFixed($attribute);

            if ($isSame && ! $attribute->isDirective() && ! $attribute->isListener() && $attribute->name !== 'key') {
                $kept[] = $attribute->written();

                $moved[] = $attribute->name;

                continue;
            }

            $isProperty = $first->isComponent() && ! $attribute->isListener() && ! $attribute->isDirective()
                && preg_match(self::HANDED_ON, $attribute->plainName()) !== 1;

            if ($isProperty) {
                $value = $this->propertyOf($attribute, $roots) ?? throw MarkupLeft::because("not every place gives {$attribute->name}");

                $kept[] = ":{$attribute->plainName()}=\"{$draft->nextValueMark()}\"";

                $draft = $draft->withValue($value);

                $moved[] = $attribute->name;
            }
        }

        $locations = array_map(self::staying(?, $shared, $moved), $roots);
        $isEmpty = $first->openEnd === $first->end;
        $written = implode(' ', [$first->tag, ...array_filter($kept)]).($isEmpty ? ' />' : '>');

        return $draft
            ->withEdit(SourceEdit::between($first->start, $first->openEnd, "<{$written}"))
            ->withOccurrenceAttributes($locations)
            ->withElement(count($shared));
    }

    /**
     * The attributes of an outer element that stay in its place.
     *
     * @param  VueElement  $root
     * @param  list<string>  $shared  the classes the component has itself
     * @param  list<string>  $moved  the names of the attributes the component has itself
     * @return list<VueAttribute>
     */
    private static function staying(VueElement $root, array $shared, array $moved): array
    {
        $staying = [];

        foreach ($root->attributes as $attribute) {
            $movedNames = array_map(ltrim(?, ':'), $moved);

            if ($attribute->name !== 'class' && in_array(ltrim($attribute->name, ':'), $movedNames, true)) {
                continue;
            }

            $classes = array_diff($attribute->classes(), $shared);

            if ($attribute->name !== 'class') {
                $staying[] = $attribute;
            } elseif ($classes !== []) {
                $staying[] = new VueAttribute('class', implode(' ', $classes), 0, 0);
            }
        }

        return $staying;
    }

    /**
     * The draft with an element inside the piece; none when the places differ in it in a way no prop or event can say.
     *
     * @param  non-empty-list<VueElement>  $elements
     * @param  ComponentDraft  $draft
     * @return ComponentDraft|null
     */
    private function withInner(array $elements, ComponentDraft $draft): ComponentDraft|null
    {
        $first = $elements[0];
        $tags = array_unique(array_map(static fn (VueElement $element): string => $element->tag, $elements));

        $isMovable = static fn (VueElement $element): bool => ! $element->isControlled()
            && ! in_array($element->tag, ['template', 'slot', 'component'], true);

        if (count($tags) > 1 || ! array_all($elements, $isMovable)) {
            return null;
        }

        $valueCount = count($draft->values);
        $drafted = $this->withInnerClasses($elements, $draft);
        $names = self::attributeNames($first);
        $hasSameNames = static fn (VueElement $element): bool => self::attributeNames($element) === $names;

        if ($drafted === null || ! array_all($elements, $hasSameNames)) {
            return null;
        }

        foreach ($first->attributes as $attribute) {
            $drafted = in_array($attribute->plainName(), ['class'], true) || $drafted === null
                ? $drafted
                : $this->withInnerAttribute($attribute, $elements, $drafted);
        }

        if ($drafted === null || ($first->isComponent() && count($drafted->values) - $valueCount > self::INNER_VALUE_LIMIT)) {
            return null;
        }

        return $this->withContent($elements, $drafted);
    }

    /**
     * The names of the attributes of an element without its classes, sorted.
     *
     * @param  VueElement  $element
     * @return list<string>
     */
    private static function attributeNames(VueElement $element): array
    {
        $names = [];

        foreach ($element->attributes as $attribute) {
            $names[] = $attribute->isListener() ? $attribute->name : $attribute->plainName();
        }

        $names = array_values(array_diff($names, ['class']));

        sort($names);

        return $names;
    }

    /**
     * The draft with the classes of an inner element: those every place has are the component's, the others a prop.
     *
     * @param  list<VueElement>  $elements
     * @param  ComponentDraft  $draft
     * @return ComponentDraft|null
     */
    private function withInnerClasses(array $elements, ComponentDraft $draft): ComponentDraft|null
    {
        $first = $elements[0];
        $bound = $first->attribute(':class');
        $isBoundAlike = static fn (VueElement $element): bool => $element->attribute(':class')?->value === $bound?->value;

        if (! array_all($elements, $isBoundAlike) || ($bound !== null && ! self::isFixed($bound))) {
            return null;
        }

        $shared = self::sharedClasses($elements);
        $given = [];

        foreach ($elements as $element) {
            $classes = array_diff($element->classes(), $shared);

            $given[] = $classes === [] ? null : new VueAttribute('class', implode(' ', $classes), 0, 0);
        }

        $draft = $draft->withElement(count($shared));

        if (array_filter($given) === []) {
            return $draft;
        }

        $static = $first->attribute('class');

        if ($static === null || $bound !== null) {
            return null;
        }

        $value = new ComponentValue(ComponentValue::CLASSES, [self::wordOf($first).'Class'], 'string', $given);
        $boundClass = ":class=\"{$draft->nextValueMark()}\"";

        $attributes = $shared === [] ? [$boundClass] : [
            self::classAttribute($shared),
            $boundClass,
        ];

        $written = implode(' ', $attributes);

        return $draft->withValue($value, SourceEdit::between($static->start, $static->end, $written));
    }

    /**
     * The draft with one attribute of an inner element: kept when it is fixed and the same everywhere, else a prop or an event.
     *
     * @param  VueAttribute  $attribute
     * @param  list<VueElement>  $elements
     * @param  ComponentDraft  $draft
     * @return ComponentDraft|null
     */
    private function withInnerAttribute(VueAttribute $attribute, array $elements, ComponentDraft $draft): ComponentDraft|null
    {
        if (! $attribute->isListener() && self::isFixed($attribute) && self::isSameEverywhere($attribute, $elements)) {
            return $draft;
        }

        $mark = $draft->nextValueMark();

        $value = $attribute->isListener()
            ? $this->eventOf($attribute, $elements)
            : $this->propertyOf($attribute, $elements);

        if ($value === null) {
            return null;
        }

        $written = $value->isEvent()
            ? "{$attribute->name}=\"emit('{$mark}', \$event)\""
            : ":{$attribute->plainName()}=\"{$mark}\"";

        return $draft->withValue($value, SourceEdit::between($attribute->start, $attribute->end, $written));
    }

    /**
     * The event a component emits for a listener every place has; none for an event no browser sends, or one the inner
     * component sends itself.
     *
     * @param  VueAttribute  $attribute
     * @param  list<VueElement>  $elements
     * @return ComponentValue|null
     */
    private function eventOf(VueAttribute $attribute, array $elements): ComponentValue|null
    {
        $event = $attribute->plainName();
        $tag = $elements[0]->tag;
        $code = $elements[0]->isComponent() ? $this->codeOfComponent($tag) : new None();
        $isSentByComponent = $code->filter(self::emits(?, $event))->isDefined();

        if (! isset(self::EVENTS[$event]) || $isSentByComponent) {
            return null;
        }

        $given = [];

        foreach ($elements as $element) {
            $listener = $element->attribute($attribute->name);

            $given[] = $listener === null ? null : new VueAttribute("@{$event}", $listener->value, 0, 0);
        }

        return new ComponentValue(ComponentValue::EVENT, [
            $event,
            $event.ucfirst(self::wordOf($elements[0])),
        ], self::EVENTS[$event], $given);
    }

    /**
     * The prop for an attribute that differs or that reads something of the place it stands in; none for one that marks or
     * styles its element.
     *
     * @param  VueAttribute  $attribute
     * @param  list<VueElement>  $elements
     * @return ComponentValue|null
     */
    private function propertyOf(VueAttribute $attribute, array $elements): ComponentValue|null
    {
        $name = $attribute->plainName();
        $isMark = preg_match('/^(?:data-|id$|key$|style$|is$)/', $name) === 1;

        if ($attribute->isDirective() || $isMark || str_contains($name, ':')) {
            return null;
        }

        $given = [];

        foreach ($elements as $element) {
            $matching = $element->attribute($name) ?? $element->attribute(":{$name}");

            if ($matching === null) {
                return null;
            }

            $given[] = $matching;
        }

        $property = self::camel(MatchRemover::remove('/^aria-/', $name));
        $word = self::wordOf($elements[0]);
        $isNamed = $property === 'name' && $elements[0]->isComponent();

        $names = $isNamed ? [
            $word,
            "{$word}Name",
        ] : [
            $property,
            $word.ucfirst($property),
        ];

        return new ComponentValue(ComponentValue::PROPERTY, $names, $this->typeOf($elements[0], $name), $given);
    }

    /**
     * The draft with what stands in an element: each element or text that cannot be shared comes in through a slot, with what stands
     * beside it and cannot be shared either.
     *
     * @param  non-empty-list<VueElement>  $elements
     * @param  ComponentDraft  $draft
     * @return ComponentDraft|null
     */
    private function withContent(array $elements, ComponentDraft $draft): ComponentDraft|null
    {
        if ($this->isFixedAlike($elements)) {
            return $this->withFixedContent($elements[0], $draft);
        }

        if ($elements[0]->isComponent() && array_any($elements, self::hasNamedContent(...))) {
            return null;
        }

        $contents = array_map(static fn (VueElement $element): array => $element->content(), $elements);
        $counts = array_unique(array_map(count(...), $contents));
        $spaces = array_unique(array_map($this->spacesIn(...), array_keys($elements), $elements), SORT_REGULAR);

        if (count($counts) > 1 || count($spaces) > 1) {
            return $this->withUnequalContent($elements, $contents, $draft);
        }

        $open = null;

        foreach (array_keys($contents[0]) as $position) {
            $nodes = array_column($contents, $position);
            $next = $contents[0][$position + 1] ?? null;
            $shared = $this->withNode($nodes, $draft, $next);

            if ($shared === null) {
                $open ??= $position;

                continue;
            }

            if ($open !== null) {
                $slotted = $this->withSlotOver($contents, $open, $position - 1, $draft);
                $shared = $this->withNode($nodes, $slotted, $next);
                $open = null;
            }

            $draft = $shared ?? $draft;
        }

        if ($open === null) {
            return $draft;
        }

        return $this->withSlotOver($contents, $open, count($contents[0]) - 1, $draft);
    }

    /**
     * The draft where the places hold another number of elements and texts: those at the start that are alike are shared, and the rest comes
     * in through one slot.
     *
     * @param  non-empty-list<VueElement>  $elements
     * @param  non-empty-list<list<VueElement|VueText>>  $contents
     * @param  ComponentDraft  $draft
     * @return ComponentDraft
     */
    private function withUnequalContent(array $elements, array $contents, ComponentDraft $draft): ComponentDraft
    {
        $least = min(array_map(count(...), $contents));

        $hasTextBeside = static fn (array $content): bool => count($content) > 1
            && array_any($content, static fn (VueElement|VueText $node): bool => $node instanceof VueText);

        $start = 0;

        while ($start < $least && ! array_any($contents, $hasTextBeside)) {
            $shared = $this->withNode(array_column($contents, $start), $draft, $contents[0][$start + 1] ?? null);

            if ($shared === null) {
                break;
            }

            $draft = $shared;
            $start++;
        }

        $ranges = [];

        foreach ($contents as $position => $content) {
            $rest = array_slice($content, $start);

            $ranges[] = $rest === []
                ? [
                    $elements[$position]->closeStart,
                    $elements[$position]->closeStart,
                ]
                : $this->rangeOf($rest[0], end($rest));
        }

        return $draft->withSlot(new ComponentSlot(self::slotNameOf(array_map(array_slice(?, $start), $contents)), $ranges));
    }

    /**
     * The draft with the element or text every place has at the same position; none when it cannot be shared.
     *
     * @param  list<VueElement|VueText>  $nodes
     * @param  ComponentDraft  $draft
     * @param  VueElement|VueText|null  $next  what follows it in the first place
     * @return ComponentDraft|null
     */
    private function withNode(array $nodes, ComponentDraft $draft, VueElement|VueText|null $next = null): ComponentDraft|null
    {
        $elements = array_values(array_filter($nodes, static fn (VueElement|VueText $node): bool => $node instanceof VueElement));
        $texts = array_values(array_filter($nodes, static fn (VueElement|VueText $node): bool => $node instanceof VueText));

        if ($elements !== [] && $texts === []) {
            return $this->withNamedInner($elements, $draft, $next);
        }

        if ($texts !== [] && $elements === []) {
            return $this->withText($texts, 'text', $draft);
        }

        return null;
    }

    /**
     * The draft with an inner element; one that holds only a text names the prop for it after what it is.
     *
     * @param  non-empty-list<VueElement>  $elements
     * @param  ComponentDraft  $draft
     * @param  VueElement|VueText|null  $next  what follows it in the first place
     * @return ComponentDraft|null
     */
    private function withNamedInner(array $elements, ComponentDraft $draft, VueElement|VueText|null $next = null): ComponentDraft|null
    {
        $known = count($draft->values);
        $drafted = $this->withInner($elements, $draft);

        if ($drafted === null) {
            return null;
        }

        $name = match (true) {
            preg_match('/^h[1-6]$/', $elements[0]->tag) === 1 => 'title',
            $elements[0]->tag === 'p' && $next !== null => 'title',
            $elements[0]->tag === 'span' && $next instanceof VueText => 'label',
            default => null,
        };

        $values = [];

        foreach ($drafted->values as $position => $value) {
            $isText = $position >= $known && $value->names[0] === 'text' && $name !== null;

            $values[] = $isText ? new ComponentValue($value->role, [
                $name,
                ...$value->names,
            ], $value->type, $value->given) : $value;
        }

        return new ComponentDraft(
            $values,
            $drafted->slots,
            $drafted->edits,
            $drafted->elementCount,
            $drafted->classCount,
            $drafted->occurrenceAttributes,
        );
    }

    /**
     * The draft with a text: kept when it is the same words everywhere, a prop when each place writes plain words or one value;
     * none for words and values mixed.
     *
     * @param  list<VueText>  $texts
     * @param  string  $name
     * @param  ComponentDraft  $draft
     * @return ComponentDraft|null
     */
    private function withText(array $texts, string $name, ComponentDraft $draft): ComponentDraft|null
    {
        $words = array_map(static fn (VueText $text): string => $text->words(), $texts);

        if (count(array_unique($words)) === 1 && ! str_contains($words[0], '{{')) {
            return $draft;
        }

        $given = [];
        $isEveryValueBound = true;

        foreach ($words as $word) {
            $isValue = preg_match('/^\{\{\s*((?:(?!\}\}).)*?)\s*\}\}$/', $word, $value) === 1;
            $isEveryValueBound = $isEveryValueBound && $isValue;

            if (! $isValue && str_contains($word, '{{')) {
                return null;
            }

            $given[] = $isValue ? new VueAttribute(":{$name}", $value[1], 0, 0) : new VueAttribute($name, $word, 0, 0);
        }

        $sharedName = $isEveryValueBound ? self::sharedLastName($given) : null;

        $names = $sharedName === null || $sharedName === $name ? [$name] : [
            $sharedName,
            $name,
        ];

        $isNumber = preg_match('/^(?:count|total|percent)$/', $names[0]) === 1;
        [$start, $end] = $this->rangeOf($texts[0], $texts[0]);

        return $draft->withValue(
            new ComponentValue(ComponentValue::PROPERTY, $names, $isNumber ? 'number' : 'string', $given),
            SourceEdit::between($start, $end, "{{ {$draft->nextValueMark()} }}"),
        );
    }

    /**
     * The name every value ends with, such as label for item.label and tab.label, when it names a prop well.
     *
     * @param  list<VueAttribute>  $given
     * @return string|null
     */
    private static function sharedLastName(array $given): string|null
    {
        $names = [];

        foreach ($given as $value) {
            $isPath = $value->value !== null && preg_match('/^[\w$?.]*?([A-Za-z]\w*)$/', $value->value, $match) === 1;

            $names[] = $isPath ? $match[1] : null;
        }

        if (count(array_unique($names)) === 1 && in_array($names[0], self::PROPERTY_NAMES, true)) {
            return $names[0];
        }

        return null;
    }

    /**
     * @param  list<list<VueElement|VueText>>  $contents
     * @param  int  $start
     * @param  int  $end
     * @param  ComponentDraft  $draft
     * @return ComponentDraft
     */
    private function withSlotOver(array $contents, int $start, int $end, ComponentDraft $draft): ComponentDraft
    {
        $filled = array_map(static fn (array $content): array => array_slice($content, $start, $end - $start + 1), $contents);
        $ranges = array_map(fn (array $content): array => $this->rangeOf($content[$start], $content[$end]), $contents);

        return $draft->withSlot(new ComponentSlot(self::slotNameOf($filled), $ranges));
    }

    /**
     * The name of a slot every place fills with the same sort of component, such as icon or actions.
     *
     * @param  list<list<VueElement|VueText>>  $filled
     * @return string|null
     */
    private static function slotNameOf(array $filled): string|null
    {
        $names = [];

        foreach (array_merge(...$filled) as $node) {
            $isComponent = $node instanceof VueElement && $node->isComponent();

            $names[] = $isComponent ? strtolower(MatchRemover::remove('/^.*(?=[A-Z])/', $node->tag)) : null;
        }

        $shared = array_values(array_unique($names));

        if (count($shared) !== 1 || $shared[0] === null) {
            return null;
        }

        if ($shared[0] === 'button') {
            return 'actions';
        }

        return $shared[0];
    }

    /**
     * Where the nodes stand, without the space around them.
     *
     * @param  VueElement|VueText  $first
     * @param  VueElement|VueText  $last
     * @return array{int, int}
     */
    private function rangeOf(VueElement|VueText $first, VueElement|VueText $last): array
    {
        $start = $first instanceof VueText ? $first->start + strspn($first->text, " \t\n") : $first->start;
        $end = $last instanceof VueText ? $last->start + strlen(rtrim($last->text)) : $last->end;

        return [
            $start,
            $end,
        ];
    }

    /**
     * Whether space stands between each two elements or texts in the element where it shows: beside a text, or between two elements on one
     * line.
     *
     * @param  int  $position
     * @param  VueElement  $element
     * @return list<bool>
     */
    private function spacesIn(int $position, VueElement $element): array
    {
        $content = $element->content();
        $spaces = [];

        foreach (array_slice($content, 1) as $index => $node) {
            $before = $content[$index];
            $between = $this->occurrences[$position]->source($this->rangeOf($before, $before)[1], $this->rangeOf($node, $node)[0]);
            $isBesideText = $before instanceof VueText || $node instanceof VueText;

            $spaces[] = Option::fromValue($between)->isDefined() && ($isBesideText || ! str_contains($between, "\n"));
        }

        return $spaces;
    }

    /**
     * Whether every place holds the same there, and nothing of it reads a value of its place.
     *
     * @param  list<VueElement>  $elements
     * @return bool
     */
    private function isFixedAlike(array $elements): bool
    {
        $sources = [];

        foreach ($elements as $position => $element) {
            $source = $this->occurrences[$position]->source($element->openEnd, $element->closeStart);

            $sources[] = trim((string) preg_replace('/\s+/', ' ', $source));
        }

        $attributes = array_merge([], ...array_map(static fn (VueElement $inner): array => $inner->attributes, array_slice($elements[0]->withDescendants(), 1)));

        $isPlain = static fn (VueAttribute $attribute): bool => self::isFixed($attribute) && ! $attribute->isListener()
            && ! in_array($attribute->name, ['id', 'ref'], true);

        return count(array_unique($sources)) === 1
            && ! str_contains($sources[0], '{{')
            && ! str_contains($sources[0], '<slot')
            && array_all($attributes, $isPlain);
    }

    /**
     * @param  VueElement  $element
     * @param  ComponentDraft  $draft
     * @return ComponentDraft
     */
    private function withFixedContent(VueElement $element, ComponentDraft $draft): ComponentDraft
    {
        foreach (array_slice($element->withDescendants(), 1) as $inner) {
            $draft = $inner->isTemplate() ? $draft : $draft->withElement(count(StyleClassReader::classesOf($inner)));
        }

        return $draft;
    }

    /**
     * Whether a component is handed the content of a slot by name, which no other slot can stand around.
     */
    private static function hasNamedContent(VueElement $element): bool
    {
        $isNamed = static fn (VueAttribute $attribute): bool => str_starts_with($attribute->name, '#') || str_starts_with($attribute->name, 'v-slot');

        return array_any(
            $element->elements(),
            static fn (VueElement $child): bool => $child->isTemplate() && array_any($child->attributes, $isNamed),
        );
    }

    /**
     * The fixed classes every one of the elements has, in the order the first has them.
     *
     * @param  list<VueElement>  $elements
     * @return list<string>
     */
    private static function sharedClasses(array $elements): array
    {
        $classes = array_map(
            static fn (VueElement $element): array => $element->classes(),
            $elements,
        );

        return array_values(array_intersect(...$classes));
    }

    /**
     * @param  list<string>  $classes
     * @return string
     */
    private static function classAttribute(array $classes): string
    {
        return 'class="'.implode(' ', $classes).'"';
    }

    /**
     * @param  VueAttribute  $attribute
     * @param  list<VueElement>  $elements
     * @return bool
     */
    private static function isSameEverywhere(VueAttribute $attribute, array $elements): bool
    {
        $isSame = static function (VueElement $element) use ($attribute): bool {
            $matching = $element->attribute($attribute->name);

            return $matching !== null && $matching->value === $attribute->value;
        };

        return array_all($elements, $isSame);
    }

    /**
     * Whether the attribute means the same in another file: plain words, or code that names nothing.
     */
    private static function isFixed(VueAttribute $attribute): bool
    {
        if (! $attribute->isBound()) {
            return true;
        }

        if ($attribute->value === null) {
            return false;
        }

        $withoutTexts = MatchRemover::remove('/\'[^\']*\'|"[^"]*"/', $attribute->value);
        $withoutKeys = MatchRemover::remove('/(?<=[{,])\s*[\w$]+\s*:|\b(?:true|false|null|undefined)\b/', $withoutTexts);

        return ! $attribute->isDirective() && preg_match('/[A-Za-z_$`]/', $withoutKeys) !== 1;
    }

    /**
     * The TypeScript type of an attribute of an element: that of the component's own prop, or what the browser takes.
     */
    private function typeOf(VueElement $element, string $name): string
    {
        if (! $element->isComponent()) {
            if (in_array($name, self::BOOLEANS, true)) {
                return 'boolean';
            }

            return 'string';
        }

        $property = self::camel($name);
        $declared = $this->codeOfComponent($element->tag)->flatMap(self::declaredTypeOf(?, $property));

        $componentType = "InstanceType<typeof {$element->tag}>[\"\$properties\"][\"{$property}\"]";

        return $declared->getOrElse($componentType);
    }

    /**
     * The plain type the component's code declares for the property; none for a type it does not write plainly.
     *
     * @param  string  $code
     * @param  string  $property
     * @return Option<string>
     */
    private static function declaredTypeOf(string $code, string $property): Option
    {
        if (preg_match('/defineProps<\{(.*?)\}>/s', $code, $properties) !== 1
            || preg_match("/(?:^|[;{\\s]){$property}\\??:\\s*([^;]+?)\\s*(?:;|$)/", trim($properties[1]), $type) !== 1) {
            return new None();
        }

        if (preg_match('/^(?:string|number|boolean|undefined|"[^"]*"|\||\s)+$/', $type[1]) === 1) {
            return new Some($type[1]);
        }

        return new None();
    }

    /**
     * The code of a component the first place imports; none for one of a package.
     *
     * @param  string  $tag
     * @return Option<string>
     */
    private function codeOfComponent(string $tag): Option
    {
        $file = $this->occurrences[0]->file;
        $import = $file->importOf($tag);
        $target = $import === null ? null : $file->targetOf($import->specifier);

        if ($target === null) {
            return new None();
        }

        return ($this->codeOf)($target);
    }

    /**
     * Whether the component's code declares that it sends the event.
     */
    private static function emits(string $code, string $event): bool
    {
        return preg_match("/defineEmits<.*?\\b{$event}\\b.*?>\\(/s", $code) === 1;
    }

    /**
     * A word for an element in the name of a value: what its tag stands for.
     */
    private static function wordOf(VueElement $element): string
    {
        return match (true) {
            preg_match('/^h[1-6]$/', $element->tag) === 1 => 'title',
            $element->tag === 'p' => 'text',
            $element->tag === 'span' => 'label',
            $element->isComponent() => lcfirst(MatchRemover::remove('/^.*(?=[A-Z])/', $element->tag)),
            default => 'content',
        };
    }

    /**
     * @param  string  $name
     * @return string
     */
    private static function camel(string $name): string
    {
        return lcfirst(Str::remove(' ', ucwords(str_replace('-', ' ', $name))));
    }
}
