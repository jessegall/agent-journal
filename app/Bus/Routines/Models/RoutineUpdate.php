<?php

declare(strict_types=1);

namespace App\Bus\Routines\Models;

use App\Bus\Routines\OutcomeTag;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\HasUlidKey;
use Illuminate\Database\Eloquent\Model;

final class RoutineUpdate extends Model implements Identifiable, LockingModel
{
    use BuildsJournalQueries;
    use HasUlidKey;

    public $timestamps = false;

    protected $table = 'routine_updates';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input' => 'array',
            'version' => 'integer',
            'accepted_at' => 'immutable_datetime',
            'delivery_sequence' => 'integer',
            'outcome_tag' => OutcomeTag::class,
            'reply' => 'array',
        ];
    }
}
