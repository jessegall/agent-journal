<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignRelations\Domain\Plans\Models;

use Domain\Tasks\Models\Task;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PhaseTask extends Model
{
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
