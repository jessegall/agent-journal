<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Support\HandlerStyleScan;
use Tests\Architecture\Support\HandlerStyleTestCase;

final class HandlerPassedDefaultTest extends HandlerStyleTestCase
{
    protected const string RULE = HandlerStyleScan::PASSED_DEFAULT;

    protected const array FINDINGS = [
        self::FIXTURE.'/TrackHandler.php: handle() Recording::createFor DEFAULT_TITLE' => 1,
    ];
}
