<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\NumberAllocation\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Concerns\HasNumber;
use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Records\Contracts\Numbered;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One entry of a group, numbered within its group like a phase within its plan.
 *
 * @property string $id
 * @property string $group_id
 * @property string $text
 */
#[Fillable(['group_id', 'text'])]
final class NumberedEntry extends Model implements Numbered
{
    use HasNumber;
    use HasUlids;
    use Linkable;

    /**
     * @return BelongsTo<NumberedGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(NumberedGroup::class);
    }

    public function numberHolder(): Model&LockingModel
    {
        return $this->relationLoaded('group') ? $this->group : $this->group()->sole();
    }

    public static function write(string $groupId, string $text): self
    {
        return self::query()->create([
            'group_id' => $groupId,
            'text' => $text,
        ]);
    }
}
