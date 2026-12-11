<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\PrivateDispatch;

use App\Deprecated\Bus\Command;

/**
 * @extends Command<string>
 */
final readonly class PrivateDispatchCommand extends Command
{
    public function __construct(public string $deck) {}
}
