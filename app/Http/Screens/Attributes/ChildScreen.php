<?php

declare(strict_types=1);

namespace App\Http\Screens\Attributes;

use App\Engine\Reflection\Reflector;
use App\Enums\Icon;
use Attribute;

/**
 * Makes a page a child of the page its layout names: its key among that page's children, which is also its part of the
 * address, the route that opens it, the translation key of its name, its icon, where it stands, lowest first, and
 * whether the page it belongs to shows it as a tab; one that is no tab opens from a menu or a link.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ChildScreen
{
    public function __construct(
        public string $key,
        public string $route,
        private string $labelKey,
        public Icon $icon,
        public int $position,
        public bool $isTab = true,
    ) {}

    /**
     * What the page says about itself as a child, or the sibling whose tab it opens under.
     *
     * @param  class-string  $page
     * @return self
     */
    public static function of(string $page): self
    {
        $reflector = Reflector::of($page);

        return $reflector->findAttribute(self::class)
            ->getOrCall(static fn (): self => self::of($reflector->attribute(SharedTab::class)->sibling));
    }

    /**
     * The name of the page where its parent lists its children, such as on a tab.
     */
    public function label(): string
    {
        return __($this->labelKey);
    }
}
