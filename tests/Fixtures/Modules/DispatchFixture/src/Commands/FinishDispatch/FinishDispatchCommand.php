<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\FinishDispatch;

use App\Engine\Bus\Command;

/**
 * Draws a card as the terminal of a generator that yields nothing.
 *
 * @extends Command<string>
 */
final readonly class FinishDispatchCommand extends Command
{
    public function __construct(public string $deck) {}
}
