<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Options\Option;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\Reflector;
use App\Http\Attributes\Scoped;
use App\Http\Screens\Attributes\KeptValue;
use App\Http\Screens\Dto\PageAddress;

/**
 * Reads which props two pages of one layout have in common, so a visit from one to the other can leave them out.
 */
final readonly class KeptValueReader
{
    public function __construct(private ReflectorFactory $reflectors) {}

    /**
     * The names of the marked props that have the same value on both pages.
     *
     * @param  PageAddress  $shown
     * @param  PageAddress  $destination
     * @return list<string>
     */
    public function namesBetween(PageAddress $shown, PageAddress $destination): array
    {
        $names = [];

        $layouts = $this->layoutOf($shown, $destination)->filterNot(
            fn (Reflector $layout): bool => $this->isNarrowedBelow($layout, $shown)
                || $this->isNarrowedBelow($layout, $destination),
        );

        foreach ($layouts as $layout) {
            foreach ($layout->properties() as $property) {
                foreach ($property->findAttribute(KeptValue::class) as $kept) {
                    if ($kept->isSameOn($shown, $destination, $layout)) {
                        $names[] = $kept->name();
                    }
                }
            }
        }

        return $names;
    }

    /**
     * The nearest class both pages are or extend.
     *
     * @param  PageAddress  $shown
     * @param  PageAddress  $destination
     * @return Option<Reflector<object>>
     */
    private function layoutOf(PageAddress $shown, PageAddress $destination): Option
    {
        $shownTypes = $this->reflectors->make($shown->page)->typeNames();
        $layouts = $this->reflectors->make($destination->page)->classAndParents();

        $shared = array_find(
            $layouts,
            static fn (Reflector $layout): bool => in_array($layout->name(), $shownTypes, true),
        );

        return Option::fromValue($shared);
    }

    /**
     * Whether the page, or a class between it and the layout, narrows the layout's records to some of them.
     *
     * @param  Reflector<object>  $layout
     * @param  PageAddress  $address
     * @return bool
     */
    private function isNarrowedBelow(Reflector $layout, PageAddress $address): bool
    {
        $classes = $this->reflectors->make($address->page)->classAndParents();

        $layouts = $layout->typeNames();
        $scoped = array_filter($classes, static fn (Reflector $class): bool => $class->hasAttribute(Scoped::class));

        return array_any($scoped, static fn (Reflector $class): bool => ! in_array($class->name(), $layouts, true));
    }
}
