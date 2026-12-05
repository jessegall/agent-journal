<?php

declare(strict_types=1);

namespace Tests\Fixtures\Contracts;

use App\Records\Concerns\RaisesEvents;
use App\Support\Eloquent\Contracts\EventSource;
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

    /**
     * Inserts the row unless its id is taken, raising its fact only when it inserted.
     */
    public static function claimOnce(int $id, string $name): self
    {
        $record = new self();
        $record->id = $id;
        $record->name = $name;

        if ($record->insertIfAbsent()) {
            $record->raise(new RecordRenamed($id, $name));
        }

        return $record;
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
