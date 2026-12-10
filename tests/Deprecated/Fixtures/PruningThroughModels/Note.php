<?php

declare(strict_types=1);

namespace Tests\Fixtures\PruningThroughModels;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * A note pruned through its own prunable() query: the check leaves it alone.
 */
final class Note extends Model
{
    use MassPrunable;

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<', CarbonImmutable::now()->subDays(7));
    }
}
