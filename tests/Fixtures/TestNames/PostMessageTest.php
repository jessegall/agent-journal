<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestNames;

use App\Messages\Commands\SendMessage\SendMessageCommand;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * Named for something other than the command it tests.
 */
#[TestsCommand(SendMessageCommand::class)]
final class PostMessageTest {}
