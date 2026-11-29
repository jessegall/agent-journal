<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerRunsCommand;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use Tests\Fixtures\PhpStan\HandlerAnswerType\CardDrawn;

final readonly class FacadeFactHandler implements CommandHandler
{
    public function __construct(private FixtureFacts $facts) {}

    public function handle(Command $child): null
    {
        $this->facts->publishAfterCommit(new CardDrawn());

        return null;
    }
}
