<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Bus;

use App\Deprecated\Bus\CommittedListenerFailureReporter;
use App\Deprecated\Bus\Contracts\CommittedListenerFailureReporter as CommittedListenerFailuresContract;
use App\Deprecated\Bus\Exceptions\CommittedFactListenerFailed;
use App\Deprecated\Bus\Publication;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Exceptions;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Tests\Fixtures\Contracts\RecordRenamed;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * A listener that fails on a committed fact is one incident: reported once, naming the fact and the listener, with
 * no second log line repeating it.
 */
#[TestsMachinery(CommittedListenerFailureReporter::class)]
final class CommittedListenerFailureReporterTest extends TestCase
{
    public function test_one_failing_listener_is_reported_once_naming_its_event_and_listener(): void
    {
        Exceptions::fake();
        $log = $this->createMock(LoggerInterface::class);
        $log->expects($this->never())->method('error');
        $this->app->instance(LoggerInterface::class, $log);
        $this->app->instance(
            CommittedListenerFailuresContract::class,
            $this->app->make(CommittedListenerFailureReporter::class),
        );
        $this->app->forgetInstance(Publication::class);
        $listener = function (): void {
            throw new RuntimeException('the broadcaster failed');
        };
        $this->app->make(Dispatcher::class)->listen(RecordRenamed::class, $listener);
        $line = __LINE__ - 4;

        $this->app->make(Dispatcher::class)->dispatch(new RecordRenamed(1, 'renamed'));

        Exceptions::assertReportedCount(1);
        Exceptions::assertReported(fn (CommittedFactListenerFailed $failure) => $failure->context() === [
            'event' => RecordRenamed::class,
            'listener' => 'Closure at '.__FILE__.":{$line}",
        ]);
    }
}
