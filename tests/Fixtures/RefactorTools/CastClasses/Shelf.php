<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CastClasses;

use App\Casts\OptionCast;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use Override;
use Spatie\LaravelData\DataCollection;

/**
 * A shelf whose casts join a cast and its class into a string, where asCast() names them; a cast already named that
 * way is left.
 */
final class Shelf extends RootModel
{
    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'label' => OptionCast::class.':'.ShelfLabel::class,
            'books' => DataCollection::class.':'.ShelfLabel::class,
            'note' => ClearableOption::asCast(ShelfLabel::class),
        ];
    }
}
