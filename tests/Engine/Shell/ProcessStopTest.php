<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Shell\Dto\ProcessStop;
use App\Engine\Shell\Enums\StopReason;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProcessStop::class)]
final class ProcessStopTest extends EngineTestCase
{
    public function test_a_process_nobody_stops_waits_for_no_end(): void
    {
        $stop = new ProcessStop(new None(), new None(), new None());

        $this->assertFalse($stop->isRequested());
        $this->assertFalse($stop->isOverdue());
        $this->assertFalse($stop->hasFailed());
        $this->assertTrue($stop->needsReason());
    }

    #[TestWith([119, false])]
    #[TestWith([120, true])]
    public function test_a_stop_is_overdue_after_two_minutes(int $seconds, bool $isOverdue): void
    {
        $this->freezeTime();

        $requestedAt = now()->subSeconds($seconds)->toIso8601String();
        $stop = new ProcessStop(new Some($requestedAt), new None(), new None());

        $this->assertTrue($stop->isRequested());
        $this->assertSame($isOverdue, $stop->isOverdue());
    }

    public function test_a_reason_is_kept_once(): void
    {
        $requested = new ProcessStop(new Some(now()->toIso8601String()), new None(), new None());
        $explained = new ProcessStop(new None(), new None(), new Some(StopReason::Unanswered));

        $this->assertFalse($requested->needsReason());
        $this->assertFalse($explained->needsReason());
    }
}
