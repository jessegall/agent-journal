<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Pages\ListPage\Data\PageActionData;

/**
 * A page's actions: the one primary action, the secondary ones beside it, and the menu behind the ellipsis with the
 * label it is read by.
 *
 * @deprecated
 */
#[TypeScript]
final class PageActionSetData extends Data
{
    /**
     * @param  list<PageActionData>  $secondary
     * @param  list<PageActionData>  $menu
     */
    public function __construct(
        public readonly PageActionData|Optional $primary = new Optional(),
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $secondary = [],
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $menu = [],
        public readonly string $menuLabel = 'More actions',
    ) {}

    /**
     * A page with no actions.
     */
    public static function none(): self
    {
        return new self();
    }

    /**
     * A page's actions led by its primary action, with the secondary ones beside it.
     *
     * @param  list<PageActionData>  $secondary
     */
    public static function led(PageActionData $primary, array $secondary = []): self
    {
        return new self($primary, $secondary);
    }
}
