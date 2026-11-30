<?php

declare(strict_types=1);

namespace App\Http\Components\Box;

use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Component\Component;
use App\Web\Creation\Exceptions\MissingFields;
use Spatie\LaravelData\Optional;

final class LayoutBoxFields
{
    private string $key;

    private BoxStyle $style = BoxStyle::Stack;

    /** @var list<Component> */
    private array $children = [];

    private LayoutSplitData|Optional $split;

    public function __construct()
    {
        $this->split = new Optional();
    }

    public function key(string $key): self
    {
        $this->key = $key;

        return $this;
    }

    public function style(BoxStyle $style): self
    {
        $this->style = $style;

        return $this;
    }

    public function children(Component ...$children): self
    {
        $this->children = array_values($children);

        return $this;
    }

    public function split(LayoutSplitData $split): self
    {
        $this->split = $split;

        return $this;
    }

    public function asSplit(): self
    {
        return $this->style(BoxStyle::Split);
    }

    /**
     * The list a split shows on its left, its first child.
     */
    public function list(Component $list): self
    {
        return $this->children($list);
    }

    /**
     * The parts a split shows in its reader, after its list.
     */
    public function reader(Component ...$reader): self
    {
        $this->children = [
            ...$this->children,
            ...array_values($reader),
        ];

        return $this;
    }

    public function finish(): LayoutBox
    {
        if (! isset($this->key)) {
            throw MissingFields::forType(LayoutBox::class, 'key');
        }

        return new LayoutBox(
            key: $this->key,
            style: $this->style,
            children: $this->children,
            split: $this->split,
        );
    }
}
