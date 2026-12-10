<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Decisions\MessageLine;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\StopRequested;
use Tests\Deprecated\Support\TestText;

/**
 * A test state that sends its agent one message on a stop and on a file edit, and passes every other hook.
 */
final class MessageState extends AgentState
{
    public const string TEXT = 'Task 9 waits for your review.';

    public function onFileEditRequested(FileEditRequested $input): MessageLine
    {
        return new MessageLine(TestText::of(self::TEXT));
    }

    public function onStopRequested(StopRequested $input): MessageLine
    {
        return new MessageLine(TestText::of(self::TEXT));
    }

}
