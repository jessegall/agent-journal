<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReloadSignals;

use App\Http\Pages\Contracts\ReadableRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * A shelf, which never changes once made.
 */
final class Shelf extends Model implements ReadableRecord
{
    /**
     * The shelf's name.
     */
    public function name(): string
    {
        return (string) $this->getAttribute('name');
    }
}
