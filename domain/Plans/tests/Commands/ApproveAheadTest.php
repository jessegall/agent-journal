<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Bus\CauseChain;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Data\ChainData;
use App\Engine\Records\RecordReference;
use Domain\Plans\Commands\ApproveAhead\ApproveAheadCommand;
use Domain\Plans\Contracts\PlansApi;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\Models\AheadApproval;
use Domain\Plans\Tests\Support\SaysYesJob;
use Domain\Plans\Tests\Support\SeedsApprovals;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ApproveAheadCommand::class)]
final class ApproveAheadTest extends EngineTestCase
{
    use SeedsApprovals;

    public function test_the_signed_in_user_says_yes_once_for_a_record_until_a_plan_uses_it(): void
    {
        $record = $this->record();

        $first = $this->yesTo($record);

        $this->assertSame($first['approvalId'], $this->yesTo($record)['approvalId']);
        $this->assertSame($this->user->actorId(), AheadApproval::query()->sole()->actor_id);

        $this->written($this->agent, $first);
        $this->signedIn($this->user);

        $this->assertNotSame($first['approvalId'], $this->yesTo($record)['approvalId']);
    }

    public function test_an_agent_cannot_say_yes(): void
    {
        $record = $this->record();

        $this->current()->actAs($this->agent);

        $this->assertRefusedToSayYes($record);
    }

    public function test_nobody_signed_in_cannot_say_yes(): void
    {
        $record = $this->record();

        $this->app['auth']->forgetGuards();

        $this->assertRefusedToSayYes($record);
    }

    public function test_a_job_cannot_say_yes_although_its_user_is_signed_in(): void
    {
        $record = $this->record();

        $job = static function () use ($record): void {
            app(PlansApi::class)->approveAhead($record);
        };

        $this->assertRefused('only_users_decide', static function () use ($job): void {
            dispatch($job);
        });

        $this->assertSame(0, AheadApproval::query()->count());
    }

    public function test_a_job_that_is_not_queued_cannot_say_yes(): void
    {
        $job = new SaysYesJob($this->record());

        try {
            $this->app->make(CommandBus::class)->sendLeft($job);
        } catch (PlanRefused) {
        }

        $this->assertSame(0, AheadApproval::query()->count());
    }

    public function test_opening_a_page_says_no_yes_and_a_post_does(): void
    {
        $record = $this->record();
        $say = static fn (): string => app(PlansApi::class)->approveAhead($record);

        Route::middleware('web')->get('/say-yes-on-read', $say);
        Route::middleware('web')->post('/say-yes', $say);

        try {
            $this->get('/say-yes-on-read');
        } catch (PlanRefused) {
        }

        $this->assertSame(0, AheadApproval::query()->count());

        $this->post('/say-yes')->assertOk();

        $this->assertSame(1, AheadApproval::query()->count());
    }

    public function test_an_automation_cannot_say_yes(): void
    {
        $record = $this->record();

        $this->app->make(CauseChain::class)->follow(ChainData::startedBy('run', 'automation:one'));

        $this->assertRefusedToSayYes($record);
    }

    public function test_no_yes_is_said_to_a_record_that_is_not_there(): void
    {
        $this->record();

        $missing = new RecordReference('plan', (string) Str::ulid());

        $this->assertRefused('approval_record_missing', fn () => $this->domain(PlansApi::class)->approveAhead($missing));
    }

    private function assertRefusedToSayYes(RecordReference $record): void
    {
        $this->assertRefused('only_users_decide', fn () => $this->domain(PlansApi::class)->approveAhead($record));
        $this->assertSame(0, AheadApproval::query()->count());
    }
}
