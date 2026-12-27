<?php

declare(strict_types=1);

namespace Tests\Automation;

use App\Engine\Records\RecordReference;
use Carbon\CarbonImmutable;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Data\CreateAutomationDraftData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\DraftGapFinder;
use Domain\Automation\Support\ExampleDraftFactory;
use Domain\Automation\Support\ExampleRegistry;
use Domain\Automation\Support\Timetable;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Models\Inbox;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExampleDraftFactory::class)]
final class ExampleDraftFactoryTest extends EngineTestCase
{
    use MakesAutomations;
    use MakesDrafts;
    use UsesAutomationTools;

    /**
     * @param  string  $example
     * @param  string  $trigger
     * @param  string  $action
     * @param  list<string>  $left  what the place has nothing to fill in with
     */
    #[DataProvider('examples')]
    public function test_an_example_opens_a_draft_that_is_filled_in(
        string $example,
        string $trigger,
        string $action,
        array $left = [],
    ): void {
        [, $home] = $this->workingHome();

        $draft = $this->startedFrom($example, $home);
        $definition = $draft->definition();
        $gaps = $this->app->make(DraftGapFinder::class)->in($definition, $draft->homeReference());

        $name = $this->app->make(ExampleRegistry::class)->find($example)->get()->text('name');

        $this->assertSame($name, $definition->title());
        $this->assertSame($trigger, $definition->textOf('trigger.type'));
        $this->assertSame($action, $definition->textOf('action.key'));
        $this->assertSame($left, $gaps);
    }

    /**
     * Each example, with when it runs, what it does and what is left in a chat without a project.
     *
     * @return array<string, array{0: string, 1: string, 2: string, 3?: list<string>}>
     */
    public static function examples(): array
    {
        return [
            'errors' => ['errors', 'time', 'chat.send_message', ['integrations.name:GitHub', 'integrations.name:Sentry']],
            'tests' => ['tests', 'check', 'chat.send_message', ['trigger.target']],
            'plan' => ['plan', 'time', 'chat.send_message'],
            'review' => ['review', 'event', 'delegation.start_child', ['action.input.profile']],
            'notes' => ['notes', 'time', 'chat.send_message'],
            'blocked' => ['blocked', 'said', 'notifications.create'],
            'packages' => ['packages', 'time', 'tasks.create', ['action.input.project']],
            'site' => ['site', 'check', 'notifications.create', ['trigger.target', 'trigger.command']],
            'decisions' => ['decisions', 'event', 'chat.send_message'],
            'branches' => ['branches', 'time', 'delegation.start_child', ['action.input.profile']],
        ];
    }

    public function test_the_times_are_those_on_the_cards(): void
    {
        [, $home] = $this->workingHome();

        $this->travelTo(CarbonImmutable::parse('2026-12-24 14:00', 'Europe/Amsterdam'));

        $this->assertSame('2026-12-25 09:00', $this->nextTimeOf('errors', $home));
        $this->assertSame('2026-12-25 08:30', $this->nextTimeOf('plan', $home));
        $this->assertSame('2026-12-25 16:00', $this->nextTimeOf('notes', $home));
        $this->assertSame('2027-01-01 09:00', $this->nextTimeOf('packages', $home));
        $this->assertSame('2026-12-28 07:00', $this->nextTimeOf('branches', $home));
    }

    public function test_the_agent_of_the_chat_gets_the_work(): void
    {
        [$agent, $home] = $this->workingHome();

        $review = $this->startedFrom('review', $home)->definition();
        $packages = $this->startedFrom('packages', $home)->definition();

        $this->assertSame($agent->actorId(), $review->textOf('action.input.parent'));
        $this->assertSame($agent->actorId(), $packages->textOf('action.input.holder'));
        $this->assertSame('Reviewer', $review->textOf('action.input.role'));
    }

    public function test_a_field_that_is_given_goes_over_the_example(): void
    {
        [, $home] = $this->workingHome();

        $draft = $this->startedFrom('plan', $home, ['title' => 'My plan']);

        $this->assertSame('My plan', $draft->definition()->title());
        $this->assertSame('weekdays', $draft->definition()->textOf('trigger.repeat.type'));
    }

    /**
     * The draft the acting actor starts from the example in the chat.
     *
     * @param  string  $example
     * @param  string  $home
     * @param  array<string, mixed>  $fields
     * @return AutomationDraft
     */
    private function startedFrom(string $example, string $home, array $fields = []): AutomationDraft
    {
        $data = CreateAutomationDraftData::validateAndCreate([
            'place' => RecordReference::to(Inbox::class, $home)->toText(),
            'example' => $example,
            'fields' => [...$fields, 'trigger' => ['timezone' => 'Europe/Amsterdam']],
        ]);

        return $this->storedDraft($this->dispatch(new CreateAutomationDraftCommand($data))->id);
    }

    /**
     * The next time of the example, on the clock of Amsterdam.
     */
    private function nextTimeOf(string $example, string $home): string
    {
        $trigger = TimeTriggerData::from($this->startedFrom($example, $home)->definition()->trigger());
        $next = new Timetable($trigger)->firstAfter(CarbonImmutable::now())->get();

        return $next->setTimezone('Europe/Amsterdam')->format('Y-m-d H:i');
    }
}
