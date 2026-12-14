<?php

declare(strict_types=1);

namespace Tests\Fixtures\QueueOnlyCommandValidator;

use App\Engine\Bus\Contracts\BusMessage;
use Illuminate\Contracts\Queue\ShouldQueue;

final readonly class RemindLater implements BusMessage, ShouldQueue
{
    public function __construct(public string $noteId) {}
}
