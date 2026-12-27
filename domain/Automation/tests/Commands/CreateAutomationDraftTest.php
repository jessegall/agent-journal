<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Data\CreateAutomationDraftData;
use Domain\Automation\Jobs\StartDueAutomations;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateAutomationDraftCommand::class)]
final class CreateAutomationDraftTest extends EngineTestCase
{
    use MakesAutomations;
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_a_draft_starts_with_only_what_is_known_and_never_runs_by_itself(): void
    {
        $place = $this->deskOf($this->actor());
        $draft = $this->draftIn($place, self::completeFields());

        $this->assertEquals(self::completeFields(), $draft->fields);
        $this->assertSame([], $this->draftIn($place)->fields);

        $this->travel(2)->hours();

        $this->app->make(CurrentActor::class)->withoutActor(
            fn () => $this->app->call([new StartDueAutomations(), 'handle']),
        );

        $this->assertDatabaseCount('automation_runs', 0);
        $this->assertSame(0, Automation::query()->count());
    }

    public function test_the_same_request_gives_the_same_draft(): void
    {
        $data = CreateAutomationDraftData::validateAndCreate([
            'place' => $this->deskOf($this->actor()),
            'requestKey' => 'once',
        ]);

        $first = $this->dispatch(new CreateAutomationDraftCommand($data));
        $second = $this->dispatch(new CreateAutomationDraftCommand($data));

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, AutomationDraft::query()->count());
    }

    public function test_a_sentence_fills_the_fields_and_a_chosen_field_goes_over_it(): void
    {
        $data = CreateAutomationDraftData::validateAndCreate([
            'place' => $this->deskOf($this->actor()),
            'sentence' => 'Every Friday at 16:00, tell me what we shipped',
            'fields' => ['action' => ['key' => 'chat.send_message', 'input' => ['text' => 'My own words']]],
        ]);

        $fields = $this->dispatch(new CreateAutomationDraftCommand($data))->fields;

        $this->assertSame([5], $fields['trigger']['repeat']['days']);
        $this->assertSame('My own words', $fields['action']['input']['text']);
    }

    public function test_it_takes_no_value_that_does_not_fit_its_field(): void
    {
        $place = $this->deskOf($this->actor());

        $this->assertThrows(
            fn () => $this->draftIn($place, ['trigger' => ['localTime' => 'tomorrow']]),
            ValidationException::class,
        );
    }
}
