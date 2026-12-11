<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedGroup;

use App\Deprecated\Bus\Command;

/**
 * Opens a group and answers its id.
 *
 * @extends Command<string>
 */
final readonly class CreateNumberedGroupCommand extends Command
{
    public function __construct(public string $title) {}
}
