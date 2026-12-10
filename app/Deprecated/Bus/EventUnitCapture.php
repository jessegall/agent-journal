<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Exceptions\RaisedOutsideUnit;
use App\Deprecated\Models\Support\Contracts\EventSource;
use App\Deprecated\Support\ActiveEventUnitRegistry;
use App\Deprecated\Support\Reads\Contracts\RecordCapture;
use Illuminate\Database\Eloquent\Model;
use App\Deprecated\Bus\OutsideCommandAllowance;
use App\Deprecated\Bus\EventUnit;

/**
 * Opens a slot in the active unit of a saved or deleted event source's connection, and refuses a fact raised with no
 * unit unless the seeder or a test's own seeding allows writes outside commands. It never dispatches and never runs listeners,
 * so no lifecycle observer may run a business mutation between a save and its raise.
 *
 * @deprecated
 */
final readonly class EventUnitCapture implements RecordCapture
{
    public function __construct(private ActiveEventUnitRegistry $units, private OutsideCommandAllowance $outsideCommands) {}

    public function inserted(Model&EventSource $record): void
    {
        $this->units->activeFor($record->getConnection())->forAll(fn (EventUnit $unit) => $unit->recordInsert($record));
    }

    public function persisted(Model&EventSource $record): void
    {
        $this->units->activeFor($record->getConnection())->forAll(fn (EventUnit $unit) => $unit->recordSave($record));
    }

    public function deleted(Model&EventSource $record): void
    {
        $this->units->activeFor($record->getConnection())->forAll(fn (EventUnit $unit) => $unit->recordDelete($record));
    }

    /**
     * A write outside a command loses nothing, but a fact raised there would reach nobody.
     *
     * @throws RaisedOutsideUnit
     */
    public function raising(Model&EventSource $record): void
    {
        if ($this->needsActiveEventUnit($record)) {
            throw RaisedOutsideUnit::for($record::class);
        }
    }

    private function needsActiveEventUnit(mixed $record): bool
    {
        return $this->units->activeFor($record->getConnection())->isEmpty() && ! $this->outsideCommands->isAllowed();
    }
}
