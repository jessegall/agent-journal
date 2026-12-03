<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerAnswerType;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;

final readonly class CardDrawn implements Event
{
    use DefersUntilCommit;
}
