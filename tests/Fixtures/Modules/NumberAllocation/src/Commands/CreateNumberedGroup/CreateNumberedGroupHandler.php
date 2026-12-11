<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedGroup;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Tests\Fixtures\Modules\NumberAllocation\Models\NumberedGroup;

final readonly class CreateNumberedGroupHandler implements CommandHandler
{
    public function handle(CreateNumberedGroupCommand $command): string
    {
        return NumberedGroup::open($command->title)->getKey();
    }
}
