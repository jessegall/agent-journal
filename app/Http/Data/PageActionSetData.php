<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * The actions of a page's header: its primary action, the ones beside it and those in its menu.
 */
final class PageActionSetData extends Data
{
    /**
     * @param  list<PageActionData>  $secondary
     * @param  list<PageActionData>  $menu
     */
    public function __construct(
        public readonly PageActionData|Optional $primary,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $secondary,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $menu,
        public readonly string $menuLabel,
    ) {}

    /**
     * A header with no actions.
     */
    public static function none(): self
    {
        return new self(Optional::create(), [], [], '');
    }
}
