<?php

declare(strict_types=1);

namespace Tests\Fixtures\Links;

use App\Mcp\Concerns\Linkable;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\JournalBuilder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * A second test model type to link notes to.
 *
 * @property string $id
 * @property string $name
 *
 * @method static JournalBuilder<self> query()
 */
#[Fillable(['name'])]
final class Label extends Model implements LockingModel
{
    use BuildsJournalQueries;
    use HasUlids;
    use Linkable;

    public static function named(string $name): self
    {
        return self::query()->create(['name' => $name]);
    }
}
