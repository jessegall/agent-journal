<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionCastNames;

use App\Casts\OptionCast;
use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Model;
use Override;
use App\Engine\Options\ClearableOption;

/**
 * A shelf whose label casts through OptionCast and whose note through Option.
 */
final class Shelf extends Model
{
    #[Override]
    protected function casts(): array
    {
        return [
            'note' => ClearableOption::class,
            'label' => ClearableOption::class,
        ];
    }
}
