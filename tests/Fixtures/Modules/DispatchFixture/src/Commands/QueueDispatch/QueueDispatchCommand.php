<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\QueueDispatch;

use App\Deprecated\Bus\Command;

/**
 * Answers its acknowledgement at once and draws a card when the attempt finishes.
 *
 * @extends Command<string>
 */
final readonly class QueueDispatchCommand extends Command
{
    public function __construct(public string $deck, public string $acknowledgement) {}
}
