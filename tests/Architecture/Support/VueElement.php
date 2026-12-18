<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * One element of a Vue template, with its attributes, what stands inside it, and where it stands in its file.
 */
final readonly class VueElement
{
    /**
     * @param  string  $tag
     * @param  list<VueAttribute>  $attributes
     * @param  list<VueElement|VueText>  $children
     * @param  int  $line
     * @param  int  $start  where the opening tag starts
     * @param  int  $openEnd  where the opening tag ends, and the content starts
     * @param  int  $closeStart  where the content ends
     * @param  int  $end  where the closing tag ends
     */
    public function __construct(
        public string $tag,
        public array $attributes,
        public array $children,
        public int $line,
        public int $start,
        public int $openEnd,
        public int $closeStart,
        public int $end,
    ) {}

    /**
     * Whether the element is one of the browser's own, not a component, a slot or a template.
     */
    public function isPlain(): bool
    {
        return ! in_array($this->tag, ['template', 'slot', 'component'], true) && ! $this->isComponent();
    }

    /**
     * Whether the element is a component named by its file.
     */
    public function isComponent(): bool
    {
        return preg_match('/^[A-Z]|-/', $this->tag) === 1;
    }

    /**
     * Whether the element only groups what stands in it and draws nothing.
     */
    public function isTemplate(): bool
    {
        return $this->tag === 'template';
    }

    /**
     * The elements directly inside this one.
     *
     * @return list<VueElement>
     */
    public function elements(): array
    {
        $elements = array_filter($this->children, static fn (VueElement|VueText $child): bool => $child instanceof self);

        return array_values($elements);
    }

    /**
     * What stands directly inside this element, blank text left out.
     *
     * @return list<VueElement|VueText>
     */
    public function content(): array
    {
        $isShown = static fn (VueElement|VueText $child): bool => $child instanceof self || ! $child->isBlank();

        return array_values(array_filter($this->children, $isShown));
    }

    /**
     * The attribute as it is written with this name, none when the element has none.
     */
    public function attribute(string $name): VueAttribute|null
    {
        return array_find($this->attributes, static fn (VueAttribute $attribute): bool => $attribute->name === $name);
    }

    /**
     * The style classes the element's class attribute names; none for an element without one.
     *
     * @return list<string>
     */
    public function classes(): array
    {
        $class = $this->attribute('class');

        if ($class === null) {
            return [];
        }

        return $class->classes();
    }

    /**
     * Whether the element is shown on a condition, once per item, or named as the content of a slot.
     */
    public function isControlled(): bool
    {
        $isControl = static fn (VueAttribute $attribute): bool => preg_match('/^(?:v-(?:if|else|else-if|for|slot|model|html|text|show|memo|once)\b|#|ref$|:ref$|:key$|key$)/', $attribute->name) === 1;

        return array_any($this->attributes, $isControl);
    }

    /**
     * The element and every element inside it, in the order they are written.
     *
     * @return non-empty-list<VueElement>
     */
    public function withDescendants(): array
    {
        $all = [$this];

        foreach ($this->elements() as $element) {
            $all = [
                ...$all,
                ...$element->withDescendants(),
            ];
        }

        return $all;
    }
}
