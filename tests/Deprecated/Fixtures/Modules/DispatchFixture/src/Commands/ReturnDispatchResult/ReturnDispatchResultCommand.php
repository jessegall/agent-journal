<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\ReturnDispatchResult;

use App\Deprecated\Bus\Command;

/**
 * Draws a card by returning the draw as its answer.
 *
 * @extends Command<string>
 */
final readonly class ReturnDispatchResultCommand extends Command
{
    public function __construct(public string $deck) {}
}
