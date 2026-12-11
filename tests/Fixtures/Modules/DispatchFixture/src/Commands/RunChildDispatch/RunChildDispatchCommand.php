<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch;

use App\Deprecated\Bus\Command;

/**
 * Draws a card by yielding the draw and returning its reply.
 *
 * @extends Command<string>
 */
final readonly class RunChildDispatchCommand extends Command
{
    public function __construct(public string $deck) {}
}
