<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedEntry;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Tests\Fixtures\Modules\NumberAllocation\Exceptions\EntryRefused;
use Tests\Fixtures\Modules\NumberAllocation\Models\NumberedEntry;

final readonly class CreateNumberedEntryHandler implements CommandHandler
{
    public function handle(CreateNumberedEntryCommand $command): int
    {
        $entry = NumberedEntry::write($command->groupId, $command->text);

        if ($command->isRefusedAfterSave) {
            throw EntryRefused::because('the entry was refused after it was numbered');
        }

        return $entry->number;
    }
}
