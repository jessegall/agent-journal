<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Routes;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\Broadcasts\CheckPreviewShown;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Http\Controllers\PreviewCheckController;
use Domain\Automation\Jobs\PreviewCheck;
use Domain\Automation\Tests\Support\DeskCheckRunner;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PreviewCheckController::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class PreviewCheckControllerTest extends EngineTestCase
{
    use MakesAutomations;
    use SeedsInbox;

    public function test_a_preview_reports_how_the_check_ends_without_saving_or_triggering_an_automation(): void
    {
        $actor = $this->actor();
        $home = $this->openInbox('Website', [$actor]);
        $broken = static fn (): CheckResultData => CheckResultData::exited(1, 'failed');
        $trial = (string) Str::uuid();
        $queued = Queue::fake([PreviewCheck::class]);
        Event::fake([CheckPreviewShown::class]);

        $this->app->instance(DeskCheckRunner::class, new DeskCheckRunner($broken));

        $response = $this->postJson('/automation-checks/preview', [
            'place' => "inbox:{$home->id}",
            'target' => $this->deskOf($actor),
            'command' => 'npm test',
            'trial' => $trial,
        ]);

        $response->assertAccepted()->assertJsonPath('trial', $trial);
        Event::assertNotDispatched(CheckPreviewShown::class);

        $duplicate = $this->postJson('/automation-checks/preview', [
            'place' => "inbox:{$home->id}",
            'target' => $this->deskOf($actor),
            'command' => 'npm test',
            'trial' => (string) Str::uuid(),
        ]);

        $duplicate->assertOk()->assertJsonPath('result.status', CheckStatus::Running->value);

        $job = $queued->pushed(PreviewCheck::class)->sole();
        $this->app->call([$job, 'handle']);

        Event::assertDispatched(CheckPreviewShown::class, function (CheckPreviewShown $shown) use ($actor, $trial): bool {
            return $shown->viewerId === $actor->actorId()
                && $shown->trial === $trial
                && $shown->result->status === CheckStatus::Failing;
        });
        $this->assertDatabaseCount('automations', 0);
        $this->assertDatabaseCount('automation_runs', 0);
    }

    public function test_a_writable_chat_does_not_grant_a_preview_of_what_another_user_checks(): void
    {
        $owner = $this->actor();
        $viewer = $this->actor();
        $home = $this->openInbox('Website', [$viewer]);

        $this->assertThrows(fn () => $this->postJson('/automation-checks/preview', [
            'place' => "inbox:{$home->id}",
            'target' => $this->deskOf($owner),
            'command' => 'npm test',
            'trial' => (string) Str::uuid(),
        ]), AuthorizationException::class);
    }
}
