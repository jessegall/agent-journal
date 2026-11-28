<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerAnswerType;

use App\Bus\Contracts\CommandHandler;
use App\Support\Decisions\Decision;

final class DecisionResultHandler implements CommandHandler
{
    public function handle(CardCommand $command): Decision
    {
        return Decision::allow();
    }
}
