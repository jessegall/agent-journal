<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveDeletedRecordMarks;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Chat\Commands\ChatCommand;

/**
 * Removes the marks of deleted records from every chat, which keeps no line that says they are gone.
 *
 * @extends ChatCommand<void>
 */
#[InternalCommand]
final readonly class RemoveDeletedRecordMarksCommand extends ChatCommand
{
    /**
     * @param  list<string>  $records  record references as text
     */
    public function __construct(public array $records) {}
}
