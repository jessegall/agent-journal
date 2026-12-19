<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandData;

use App\Engine\Bus\Command;

/**
 * @extends Command<null>
 */
final readonly class CreateShelfCommand extends Command
{
    public function __construct(public CreateShelfData $data) {}
}
