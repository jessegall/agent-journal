<?php

declare(strict_types=1);

namespace Tests\Fixtures\RecordVerbs;

use App\Engine\Bus\Command;

final readonly class CreateShelfAnswerCommand extends Command
{
    public function __construct(public string $shelfId) {}
}
