<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\NumberAllocation\Models;

use App\Mcp\Concerns\Linkable;
use App\Models\Support\Concerns\BuildsJournalQueries;
use App\Models\Support\Concerns\HasNumber;
use App\Models\Support\Contracts\Identifiable;
use App\Models\Support\Contracts\LockingModel;
use App\Models\Support\HasUlidKey;
use App\Models\Support\JournalBuilder;
use App\Records\Contracts\Numbered;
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
