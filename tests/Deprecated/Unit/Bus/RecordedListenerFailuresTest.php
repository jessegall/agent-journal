<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Bus;

use App\Deprecated\Bus\Exceptions\CommittedFactListenerFailed;
use Illuminate\Support\Facades\Exceptions;
use PHPUnit\Framework\AssertionFailedError;
use RuntimeException;
use Tests\Fixtures\Communication\FailingMessageListener;
use Tests\Fixtures\Contracts\RecordRenamed;
use Tests\Deprecated\Support\Bus\RecordedListenerFailureSink;
use Tests\Deprecated\TestCase;

/**
 * The test recorder matches an expected listener failure by the listener's identity and counts each occurrence: an
 * extra failure, a listener whose name only shares a prefix, and an expected failure that never came all fail.
 */
final class RecordedListenerFailuresTest extends TestCase
{
    public function test_two_failures_of_one_listener_with_one_expectation_fail_the_test(): void
    {
        $recorder = $this->recorder();
        $recorder->expect(FailingMessageListener::class);

        $recorder->take($this->failureOf(FailingMessageListener::class.'@handle'));
        $recorder->take($this->failureOf(FailingMessageListener::class.'@handle'));

        $this->assertThrows(fn () => $recorder->assertAllExpected(), AssertionFailedError::class);
    }

    public function test_two_expected_failures_of_one_listener_pass(): void
    {
        $recorder = $this->recorder();
        $recorder->expect(FailingMessageListener::class, times: 2);

        $recorder->take($this->failureOf(FailingMessageListener::class.'@handle'));
        $recorder->take($this->failureOf(FailingMessageListener::class.'@handle'));

        $recorder->assertAllExpected();
    }

    public function test_a_listener_whose_name_shares_a_prefix_is_not_matched(): void
    {
        $recorder = $this->recorder();
        $recorder->expect(FailingMessageListener::class);

        $recorder->take($this->failureOf(FailingMessageListener::class.'Copy@handle'));

        $this->assertThrows(fn () => $recorder->assertAllExpected(), AssertionFailedError::class);
    }

    public function test_an_expected_failure_that_never_came_fails_the_test(): void
    {
        $recorder = $this->recorder();
        $recorder->expect(FailingMessageListener::class);

        $this->assertThrows(fn () => $recorder->assertAllExpected(), AssertionFailedError::class);
    }

    public function test_a_closure_is_matched_by_its_position(): void
    {
        $recorder = $this->recorder();
        $listener = function (): void {};
        $recorder->expect($listener);
        $line = __LINE__ - 2;

        $recorder->take($this->failureOf('Closure at '.__FILE__.":{$line}"));

        $recorder->assertAllExpected();
    }

    private function recorder(): RecordedListenerFailureSink
    {
        Exceptions::fake();

        return new RecordedListenerFailureSink($this->app);
    }

    private function failureOf(string $listener): CommittedFactListenerFailed
    {
        return CommittedFactListenerFailed::of(RecordRenamed::class, $listener, new RuntimeException('it failed'));
    }
}
