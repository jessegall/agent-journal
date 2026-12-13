<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Sessions\CurrentRun;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Log\Context\Repository;

#[EngineTest(CurrentRun::class)]
final class CurrentRunTest extends EngineTestCase
{
    private const string SUBJECT = 'note:01JAAAAAAAAAAAAAAAAAAAAAAA';

    public function test_the_subject_is_the_one_of_the_run_behind_the_request(): void
    {
        $this->workInRun($this->actor(), self::SUBJECT);

        $this->assertSame(self::SUBJECT, $this->domain(CurrentRun::class)->subject()->get());
    }

    public function test_a_request_of_no_run_has_no_subject(): void
    {
        $this->actor();

        $this->assertTrue($this->domain(CurrentRun::class)->subject()->isEmpty());
    }

    public function test_the_run_is_not_the_one_of_another_actor_who_acts_meanwhile(): void
    {
        $this->workInRun($this->actor(), self::SUBJECT);

        $subject = $this->asActor($this->newActor(), fn () => $this->domain(CurrentRun::class)->subject());

        $this->assertTrue($subject->isEmpty());
    }

    public function test_a_job_the_request_queued_knows_the_run(): void
    {
        $actor = $this->actor();

        $this->workInRun($actor, self::SUBJECT);

        $context = $this->app->make(Repository::class);
        $queued = $context->dehydrate();

        $context->flush();

        $this->assertTrue($this->domain(CurrentRun::class)->subject()->isEmpty());

        $context->hydrate($queued);

        $subject = $this->asActor($actor, fn () => $this->domain(CurrentRun::class)->subject());

        $this->assertSame(self::SUBJECT, $subject->get());
    }
}
