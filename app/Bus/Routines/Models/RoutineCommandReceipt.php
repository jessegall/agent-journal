<?php

declare(strict_types=1);

namespace App\Bus\Routines\Models;

use App\Bus\Routines\ActionDirection;
use App\Bus\Routines\OutcomeTag;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\HasUlidKey;
use Illuminate\Database\Eloquent\Model;

final class RoutineCommandReceipt extends Model implements Identifiable, LockingModel
{
    use BuildsJournalQueries;
    use HasUlidKey;

    public $timestamps = false;

    protected $table = 'routine_command_receipts';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => ActionDirection::class,
            'command_version' => 'integer',
            'outcome_tag' => OutcomeTag::class,
            'result' => 'array',
        ];
    }
}
