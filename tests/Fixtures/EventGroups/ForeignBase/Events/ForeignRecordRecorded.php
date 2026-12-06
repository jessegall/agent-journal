<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventGroups\ForeignBase\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A foreign base event on its own base.
 */
final readonly class ForeignRecordRecorded implements ForeignBaseEvent
{
    use DefersUntilCommit;
}
