<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestNames;

use App\Messages\Commands\SendMessage\SendMessageCommand;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * Named after the command it tests.
 */
#[TestsCommand(SendMessageCommand::class)]
final class SendMessageTest {}
