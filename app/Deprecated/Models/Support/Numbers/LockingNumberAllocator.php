<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Numbers;

use App\Deprecated\Bus\Contracts\CommandTransaction;
use App\Deprecated\Bus\OutsideCommandAllowance;
use App\Deprecated\Models\Exceptions\NumberHolderUnsaved;
use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Records\Contracts\Numbered;
use App\Deprecated\Records\Models\NumberGroup;
use App\Deprecated\Records\Numbers\NumberedTypeRegistry;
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
