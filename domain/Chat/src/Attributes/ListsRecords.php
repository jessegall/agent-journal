<?php

declare(strict_types=1);

namespace Domain\Chat\Attributes;

use App\Engine\Domains\RootModel;
use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * Names the model whose records a tab beside a chat lists. The page that shows one of them shares the tab.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ListsRecords
{
    /**
     * @param  class-string<RootModel>  $model
     * @param  string  $route  the route of the page one of them has of its own
     */
    public function __construct(public string $model, public string $route) {}

    /**
     * What the tab lists.
     *
     * @param  class-string  $page
     * @return self
     */
    public static function of(string $page): self
    {
        return Reflector::of($page)->attribute(self::class);
    }
}
