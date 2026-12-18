<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TimeTexts;

use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * A lease whose issue time is given as a text; its end time given as a time and its label as a text are left.
 */
final class Lease extends Model
{
    public function issue(): void
    {
        $this->issued_at = now()->startOfSecond()->toIso8601String();
        $this->ends_at = now()->addDay();
        $this->label = now()->format('Y-m-d');

        $this->save();
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'issued_at' => 'immutable_datetime',
            'ends_at' => 'datetime',
        ];
    }
}
