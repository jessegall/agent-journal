<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Support\HandlerStyleScan;
use Tests\Architecture\Support\HandlerStyleTestCase;

final class HandlerConstructorReadTest extends HandlerStyleTestCase
{
    protected const string RULE = HandlerStyleScan::CONSTRUCTOR_READ;

    protected const array FINDINGS = [
        self::FIXTURE.'/TrackHandler.php: handle() Recording::createFor' => 1,
        self::FIXTURE.'/TrackHandler.php: length() Recording::createFor' => 1,
    ];
}
