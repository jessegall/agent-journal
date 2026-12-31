<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use Domain\Automation\Commands\CreateExampleAutomations\CreateExampleAutomationsCommand;
use Domain\Automation\Data\CreateExampleAutomationsData;
use Domain\Automation\Data\MadeAutomationsData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateExampleAutomationsCommand::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class CreateExampleAutomationsTest extends EngineTestCase
{
    use AutomatesChats;
    use UsesAutomationTools;

    public function test_each_chosen_example_becomes_a_paused_automation_in_the_chat(): void
    {
        [, $home, $user] = $this->workingHome();

        $made = $this->make($home, ['plan', 'notes']);
        $automations = Automation::query()->oldest('number')->get();

        $this->assertSame($made->automationIds, $automations->modelKeys());

        $this->assertSame(
            [__('automation.example.plan.name'), __('automation.example.notes.name')],
            $automations->pluck('title')->all(),
        );

        foreach ($automations as $automation) {
            $this->assertSame(AutomationStatus::Off, $automation->status);
            $this->assertSame(self::chatPlace($home), $automation->place);
            $this->assertSame($user->actorId(), $automation->actor_id);
            $this->assertSame($made->version, $automation->version);
            $this->assertSame('Europe/Amsterdam', $automation->trigger->time()->get()->timezone);
            $this->assertTrue($automation->next_at->isEmpty());
        }

        $this->assertSame(0, AutomationDraft::query()->count());
    }

    public function test_none_of_them_runs_before_somebody_turns_it_on(): void
    {
        [, $home] = $this->workingHome();

        $this->make($home, ['plan']);
        $this->travel(2)->days();
        $this->runWhatIsDue();

        $this->assertSame(0, AutomationRun::query()->count());
    }

    public function test_one_that_lacks_something_in_the_chat_keeps_all_of_them_from_being_made(): void
    {
        [, $home] = $this->workingHome();

        $this->assertThrows(fn () => $this->make($home, ['plan', 'tests']), ValidationException::class);
        $this->assertThrows(fn () => $this->make($home, ['plan', 'gone']), AutomationRefused::class);

        $this->assertSame(0, Automation::query()->count());
    }

    public function test_a_page_says_how_many_were_made_and_offers_to_take_them_back(): void
    {
        [, $home] = $this->workingHome();

        $this->from('/automations')
            ->post($this->address(), $this->valuesFor($home, ['plan', 'notes']))
            ->assertInertiaFlash('notice', trans_choice('automation.use_example.created', 2))
            ->assertInertiaFlash('noticeAction.label', __('core.frontend.words.undo'))
            ->assertInertiaFlash('noticeAction.method', 'post');
    }

    public function test_a_chat_the_user_may_not_write_in_gets_none(): void
    {
        $this->workingHome();

        $other = $this->chatOf($this->newActor());

        $this->withExceptionHandling()->post($this->address(), $this->valuesFor($other, ['plan']))->assertNotFound();

        $this->assertSame(0, Automation::query()->count());
    }

    /**
     * What came of the examples in the chat, made by the acting user.
     *
     * @param  string  $chatId
     * @param  list<string>  $examples
     * @return MadeAutomationsData
     */
    private function make(string $chatId, array $examples): MadeAutomationsData
    {
        $data = CreateExampleAutomationsData::new(self::chatPlace($chatId), $examples, 'Europe/Amsterdam');

        return $this->dispatch(new CreateExampleAutomationsCommand($data));
    }

    /**
     * What the dialog sends.
     *
     * @param  string  $chatId
     * @param  list<string>  $examples
     * @return array<string, string|list<string>>
     */
    private function valuesFor(string $chatId, array $examples): array
    {
        return [
            'place' => self::chatPlace($chatId),
            'examples' => $examples,
            'timezone' => 'Europe/Amsterdam',
        ];
    }

    /**
     * Where the dialog sends it.
     */
    private function address(): string
    {
        return ReaderActionAddress::withoutRecord(CreateExampleAutomationsCommand::class);
    }

    /**
     * The chat as an automation names the record it stands in.
     */
    private static function chatPlace(string $chatId): string
    {
        return RecordReference::to(Inbox::class, $chatId)->toText();
    }
}
