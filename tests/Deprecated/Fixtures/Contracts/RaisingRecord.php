<?php

declare(strict_types=1);

namespace Tests\Fixtures\Contracts;

use App\Deprecated\Models\Support\Contracts\EventSource;
use App\Deprecated\Records\Concerns\RaisesEvents;
use Illuminate\Database\Eloquent\Model;

/**
 * A model that raises a fact of its rename, only once its own save returned true.
 *
 * @property int $id
 * @property string $name
 * @property int $times
 */
final class RaisingRecord extends Model implements EventSource
{
    use RaisesEvents;

    protected $table = 'raising_rows';

    protected $fillable = ['name', 'times'];

    /**
     * The row's morph alias: the enforced morph map names only the journal's own models, and a unit notes each insert.
     */
    public function getMorphClass(): string
    {
        return 'raising-row';
    }

    public function rename(string $name): void
    {
        $this->name = $name;
        $this->saveAndAssert();
        $this->raise(new RecordRenamed($this->id, $name));
    }

    /**
     * Counts a visit as an attribute change and its own save, which the capture sees.
     */
    public function countVisit(): void
    {
        $this->times++;
        $this->saveAndAssert();
        $this->raise(new RecordRenamed($this->id, $this->name));
    }

    public function note(): void
    {
        $this->touch();
        $this->raise(new RecordNoted($this->id));
    }
}
