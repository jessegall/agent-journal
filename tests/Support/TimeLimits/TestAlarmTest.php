<?php

declare(strict_types=1);

namespace Tests\Support\TimeLimits;

use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresPhpExtension('pcntl')]
#[TestSubject(TestAlarm::class)]
final class TestAlarmTest extends EngineTestCase
{
    public function test_the_checks_after_a_test_take_nothing_of_its_limit(): void
    {
        TestAlarm::armForTest(self::class, $this->name());
        TestAlarm::armForChecks(self::class);

        $this->assertSame(TestAlarm::PREPARATION_SECONDS, pcntl_alarm(0));
    }

    public function test_the_checks_set_no_limit_where_a_test_has_none(): void
    {
        TestAlarm::disarm();
        TestAlarm::armForChecks(self::class);

        $this->assertSame(0, pcntl_alarm(0));
    }
}
