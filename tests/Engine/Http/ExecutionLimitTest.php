<?php

declare(strict_types=1);

namespace Tests\Engine\Http;

use App\Engine\Http\ExecutionLimit;
use Closure;
use Override;
use RuntimeException;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(ExecutionLimit::class)]
final class ExecutionLimitTest extends EngineTestCase
{
    private int $earlierLimit;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->earlierLimit = self::limit();
    }

    #[Override]
    protected function tearDown(): void
    {
        set_time_limit($this->earlierLimit);

        parent::tearDown();
    }

    public function test_the_work_gets_the_time_it_may_take_and_the_request_its_limit_back(): void
    {
        set_time_limit(30);

        $this->assertSame(130, ExecutionLimit::during(120, self::limit(...)));
        $this->assertSame(30, ExecutionLimit::during(5, self::limit(...)));
        $this->assertSame(30, self::limit());
    }

    public function test_the_request_has_its_limit_back_after_work_that_failed(): void
    {
        set_time_limit(30);

        try {
            ExecutionLimit::during(120, self::failing());

            $this->fail('The failure of the work was lost.');
        } catch (RuntimeException) {
            $this->assertSame(30, self::limit());
        }
    }

    public function test_a_job_without_a_limit_gets_none(): void
    {
        set_time_limit(0);

        $this->assertSame(0, ExecutionLimit::during(120, self::limit(...)));
    }

    /**
     * The limit PHP holds now, in seconds.
     */
    private static function limit(): int
    {
        return (int) ini_get('max_execution_time');
    }

    /**
     * Work that fails.
     */
    private static function failing(): Closure
    {
        return static fn () => throw new RuntimeException('Nothing came of it.');
    }
}
