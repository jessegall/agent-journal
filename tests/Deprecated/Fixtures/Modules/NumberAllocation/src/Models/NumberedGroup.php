<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\NumberAllocation\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Concerns\BuildsJournalQueries;
use App\Deprecated\Models\Support\Concerns\HasNumber;
use App\Deprecated\Models\Support\Contracts\Identifiable;
use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Models\Support\HasUlidKey;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Records\Contracts\Numbered;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A group, numbered across the journal like a task.
 *
 * @property string $id
 * @property string $title
 *
 * @method static JournalBuilder<self> query()
 */
#[Fillable(['title'])]
final class NumberedGroup extends Model implements Identifiable, LockingModel, Numbered
{
    use BuildsJournalQueries;
    use HasNumber;
    use HasUlidKey;
    use Linkable;

    public static function open(string $title): self
    {
        return self::query()->create(['title' => $title]);
    }
}
