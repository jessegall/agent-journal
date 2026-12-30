<?php

declare(strict_types=1);

namespace Tests\Engine\Bus;

use App\Engine\Bus\DisplayDelivery;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Illuminate\Support\Facades\Log;
use LogicException;
use Mockery;
use Psr\Log\LoggerInterface;
use Tests\Engine\Bus\Fixtures\DrawnMark;
use Tests\Engine\Bus\Fixtures\RealWork;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DisplayDelivery::class)]
final class DisplayDeliveryTest extends EngineTestCase
{
    public function test_a_display_that_fails_is_logged_by_its_class_alone_and_the_next_delivery_still_runs(): void
    {
        $failure = new LogicException(DrawnMark::SECRET);
        $log = Mockery::spy(LoggerInterface::class);
        $displays = new DisplayDelivery($log, $this->app->make(ReflectorFactory::class));
        $delivered = [];

        $displays->attempt(DrawnMark::class, static fn () => throw $failure);

        $displays->attempt(DrawnMark::class, static function () use (&$delivered): void {
            $delivered[] = DrawnMark::class;
        });

        $this->assertSame([DrawnMark::class], $delivered);

        $log->shouldHaveReceived('warning')->once()->with(Mockery::any(), [
            'class' => DrawnMark::class,
            'failure' => LogicException::class,
            'place' => $failure->getFile().':'.$failure->getLine(),
            RecordSystemLogEntryData::COULD_NOT_WORK => true,
        ]);
    }

    public function test_work_that_fails_still_fails(): void
    {
        $displays = new DisplayDelivery(Log::getLogger(), $this->app->make(ReflectorFactory::class));

        $this->expectException(LogicException::class);

        $displays->attempt(RealWork::class, static fn () => throw new LogicException('stop'));
    }
}
