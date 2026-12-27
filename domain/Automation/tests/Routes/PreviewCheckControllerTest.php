<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Routes;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Http\Controllers\PreviewCheckController;
use Domain\Automation\Tests\Support\DeskCheckRunner;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Auth\Access\AuthorizationException;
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

        $this->app->instance(DeskCheckRunner::class, new DeskCheckRunner($broken));

        $response = $this->postJson('/automation-checks/preview', [
            'place' => "inbox:{$home->id}",
            'target' => $this->deskOf($actor),
            'command' => 'npm test',
        ]);

        $response->assertSuccessful()->assertJsonPath('status', CheckStatus::Failing->value);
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
        ]), AuthorizationException::class);
    }
}
