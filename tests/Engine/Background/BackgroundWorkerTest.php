<?php

declare(strict_types=1);

namespace Tests\Engine\Background;

use App\Engine\Background\BackgroundWorker;
use App\Engine\Domains\SharedServices;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Sharing\PublicLinks;
use Illuminate\Support\Facades\Exceptions;
use RuntimeException;
use Tests\Fixtures\BackgroundWork\BackgroundWorkDomain;
use Tests\Fixtures\BackgroundWork\WorkCounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BackgroundWorker::class)]
final class BackgroundWorkerTest extends EngineTestCase
{
    public function test_work_that_fails_is_reported_and_holds_up_no_other(): void
    {
        Exceptions::fake();

        $counts = $this->app->instance(WorkCounts::class, new WorkCounts());

        $this->runDomain(BackgroundWorkDomain::class);

        $worker = $this->app->make(BackgroundWorker::class);

        $worker->run();
        $worker->run();

        $worker->stop();

        $this->assertSame([2, 1], [$counts->rounds, $counts->ends]);

        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_work_that_goes_on_sees_a_setting_that_was_changed_after_its_start(): void
    {
        Exceptions::fake();

        $counts = $this->app->instance(WorkCounts::class, new WorkCounts());

        $this->runDomain(BackgroundWorkDomain::class);

        $worker = $this->app->make(BackgroundWorker::class);

        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, false));

        $worker->run();

        $this->assertFalse($counts->hasLinks);

        // The program forgets its shared services between two rounds, so the change reaches new ones alone.
        $this->app->make(SharedServices::class)->forget();

        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, true));

        $worker->run();

        $this->assertTrue($counts->hasLinks);
    }
}
