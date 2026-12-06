<?php

declare(strict_types=1);

namespace App\Bus\Routines\Models;

use App\Bus\Routines\ActionDirection;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\HasUlidKey;
use Illuminate\Database\Eloquent\Model;

final class RoutineAttempt extends Model implements Identifiable, LockingModel
{
    use BuildsJournalQueries;
    use HasUlidKey;

    public $timestamps = false;

    protected $table = 'routine_attempts';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => ActionDirection::class,
            'generation' => 'integer',
        ];
    }
}
