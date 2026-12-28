<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions\Jobs;

use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use App\Engine\Sessions\Jobs\Middleware\ReturnWhileImageIsBuilt;
use App\Engine\Sessions\Jobs\PrepareProviderImage;
use Closure;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReturnWhileImageIsBuilt::class)]
final class ReturnWhileImageIsBuiltTest extends EngineTestCase
{
    public function test_a_job_whose_image_another_worker_builds_goes_back_in_the_line(): void
    {
        $this->handle(static fn (): never => throw DriverImagePreparing::refusal());

        Queue::assertPushed(
            PrepareProviderImage::class,
            static fn (PrepareProviderImage $job): bool => $job->providerKey === 'claude',
        );
    }

    public function test_a_job_that_is_done_or_fails_for_another_reason_does_not_come_back(): void
    {
        $this->handle(static function (): void {});

        $this->assertThrows(
            fn () => $this->handle(static fn (): never => throw new RuntimeException('No room.')),
            RuntimeException::class,
        );

        Queue::assertNothingPushed();
    }

    /**
     * Passes a job that does the work through the middleware.
     *
     * @param  Closure(): void  $work
     */
    private function handle(Closure $work): void
    {
        Queue::fake();

        $this->app->make(ReturnWhileImageIsBuilt::class)->handle(new PrepareProviderImage('claude'), $work);
    }
}
