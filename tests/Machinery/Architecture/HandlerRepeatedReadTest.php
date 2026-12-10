<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Support\HandlerStyleScan;
use Tests\Architecture\Support\HandlerStyleTestCase;

final class HandlerRepeatedReadTest extends HandlerStyleTestCase
{
    protected const string RULE = HandlerStyleScan::REPEATED_READ;

    protected const array FINDINGS = [
        self::FIXTURE.'/TrackHandler.php: actorName() $command->actor()' => 1,
        self::FIXTURE.'/TrackHandler.php: handle() $command->source' => 1,
        self::FIXTURE.'/TrackHandler.php: handle() $record->title' => 1,
    ];
}
