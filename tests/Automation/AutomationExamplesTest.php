<?php

declare(strict_types=1);

namespace Tests\Automation;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Data\CreateAutomationDraftData;
use Domain\Automation\Support\ExampleRegistry;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExampleRegistry::class)]
final class AutomationExamplesTest extends EngineTestCase
{
    use MakesDrafts;
    use SeedsInbox;
    use UsesAutomationTools;

    public function test_every_domain_brings_its_own_examples_and_they_stand_in_one_order(): void
    {
        $this->workingHome();

        $this->get('/automations/new')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('start.examples', static fn (Collection $examples): bool => $examples->pluck('key')->all() === [
                'errors',
                'tests',
                'plan',
                'review',
                'notes',
                'blocked',
                'packages',
                'site',
                'decisions',
                'branches',
            ])
            ->where('start.examples.0.serviceIcon', Icon::Sentry->value)
            ->where('start.examples.3.action', __('delegation.automation.start'))
            ->where('start.examples.3.tabs', ['code', 'tasks']));
    }

    public function test_leaving_out_one_integration_and_one_field_keeps_the_others(): void
    {
        [, $home] = $this->workingHome();

        // The example of the errors uses Sentry and GitHub.
        $data = CreateAutomationDraftData::validateAndCreate([
            'place' => RecordReference::to(Inbox::class, $home)->toText(),
            'example' => 'errors',
        ]);
        $draft = $this->dispatch(new CreateAutomationDraftCommand($data));

        $this->post("/actions/ChangeAutomationDraftCommand/{$draft->id}", [
            'fields' => ['integrations' => ['name:Sentry' => null], 'title' => null],
        ])->assertRedirect();

        $changed = $this->storedDraft($draft->id)->definition();

        $this->assertSame(['name:GitHub'], array_keys($changed->services()->uses));
        $this->assertSame('', $changed->title());
        $this->assertSame('time', $changed->textOf('trigger.type'));
    }
}
