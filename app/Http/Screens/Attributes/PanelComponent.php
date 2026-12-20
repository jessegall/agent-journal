<?php

declare(strict_types=1);

namespace App\Http\Screens\Attributes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Http\Data\PageComponentData;
use Attribute;

/**
 * Names the component that draws the panel of a page, by its path from the resources/js folder of the class it stands on,
 * or of the class it names as the owner.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PanelComponent
{
    /**
     * @param  string  $path
     * @param  Option<class-string>|class-string  $owner
     */
    public function __construct(private string $path, private Option|string $owner = new None()) {}

    /**
     * The component of the page's panel, named by the page or by a layout it extends.
     *
     * @param  class-string  $page
     * @return PageComponentData
     */
    public static function of(string $page): PageComponentData
    {
        $reflector = Reflector::of($page);
        $declaring = $reflector->findClassWithAttribute(self::class)->getOrElse($reflector);

        return $declaring->attribute(self::class)->componentFor($declaring->name());
    }

    /**
     * The component, in the folder of the named owner or else of the class the attribute stands on.
     *
     * @param  class-string  $declaring
     * @return PageComponentData
     */
    private function componentFor(string $declaring): PageComponentData
    {
        $owner = Option::ensure($this->owner)->getOrElse($declaring);

        return PageComponentData::ofPage($owner, $this->path);
    }
}
