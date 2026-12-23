<?php

declare(strict_types=1);

namespace App\Http\Screens\Attributes;

use App\Engine\Reflection\Reflector;
use App\Enums\Icon;

/**
 * Where a child stands on the page it belongs to: its key among the children of that page, which is also its part of the
 * address, the route that opens it, the translation key of its name, its icon, and where it stands, lowest first.
 */
abstract readonly class ChildPlace
{
    public function __construct(
        public string $key,
        public string $route,
        private string $labelKey,
        public Icon $icon,
        public int $position,
    ) {}

    /**
     * What the child says about its place, or the sibling whose place it opens under.
     *
     * @param  class-string  $child
     * @return self
     */
    public static function of(string $child): self
    {
        $reflector = Reflector::of($child);

        return $reflector->attributesImplementing(self::class)->first()
            ->getOrCall(static fn (): self => self::of($reflector->attribute(SharedTab::class)->sibling));
    }

    /**
     * The name of the child where its parent lists its children, such as on a tab.
     */
    public function label(): string
    {
        return __($this->labelKey);
    }
}
