<?php

declare(strict_types=1);

namespace App\Models\Support\Numbers;

use App\Bus\Contracts\CommandTransaction;
use App\Bus\OutsideCommandAllowance;
use App\Models\Exceptions\NumberHolderUnsaved;
use App\Models\Support\Contracts\LockingModel;
use App\Records\Contracts\Numbered;
use App\Records\Models\NumberGroup;
use App\Records\Numbers\NumberedTypeRegistry;
use Illuminate\Database\Eloquent\Model;

/**
 * Numbers a record inside the running bus command: it locks the holder's row, then the group's, creating a missing
 * group under the holder's lock, and takes the group's next number. It never opens, commits or retries a
 * transaction, and reads the group fresh every time, so a retried command numbers again from the database.
 *
 * @deprecated
 */
final readonly class LockingNumberAllocator
{
    public function __construct(
        private CommandTransaction $transaction,
        private NumberedTypeRegistry $types,
        private OutsideCommandAllowance $outsideCommands,
    ) {}

    public function allocate(Model&Numbered $record): void
    {
        if (! $this->outsideCommands->isAllowed()) {
            $this->transaction->assertRunning($record->getConnection());
        }

        $this->types->assertNumbered($record->getMorphClass());
        $holder = $record->numberHolder();

        $isSaved = $holder->exists;

        if (! $isSaved) {
            throw NumberHolderUnsaved::for($record);
        }

        $this->assignNextNumber($record, $holder);
    }

    private function assignNextNumber(
        Model&Numbered $record,
        Model&LockingModel $holder,
    ): void {
        $holder::locked()->whereKey($holder->getKey())->sole();

        $group = NumberGroup::createForHolder(
            $holder->getMorphClass(),
            (string) $holder->getKey(),
            $record->getMorphClass(),
        );

        $number = $group->takeNumber();
        $record->assignNumber($group->id, $number);
    }
}
