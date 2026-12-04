<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Ledger\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Support\Eloquent\Concerns\HasNumber;
use App\Mcp\Concerns\Linkable;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Eloquent\HasUlidKey;
use App\Records\Contracts\Numbered;
use App\Records\Contracts\ReadableModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A ledger, numbered across the journal like a task.
 *
 * @property string $id
 * @property string $title
 */
#[Fillable(['title'])]
final class Ledger extends Model implements Identifiable, Numbered, ReadableModel
{
    use BoundedReads;
    use HasNumber;
    use HasUlidKey;
    use Linkable;

    public static function open(string $title): self
    {
        return self::query()->create(['title' => $title]);
    }
}
