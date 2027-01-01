<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\RefusableCommandSource;
use Override;

/**
 * Only the stocking of a box can be refused by a state of the test domain.
 */
final readonly class BoxCommandSource implements RefusableCommandSource
{
    #[Override]
    public function isRefusable(Command $command): bool
    {
        return $command instanceof StockBoxCommand;
    }

    #[Override]
    public function refusingState(): string
    {
        return BoxRootState::class;
    }
}
