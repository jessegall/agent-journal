<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\NumberAllocation\Models;

use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\Numbered;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Concerns\HasNumber;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\HasUlidKey;
use App\Support\Eloquent\JournalBuilder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Tests\Fixtures\Modules\NumberAllocation\Policies\NumberAllocationPolicy;

/**
 * A group, numbered across the journal like a task.
 *
 * @property string $id
 * @property string $title
 *
 * @method static JournalBuilder<self> query()
 */
#[Fillable(['title'])]
#[UsePolicy(NumberAllocationPolicy::class)]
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
