<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Jobs\MarkNewPlan;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkNewPlan::class)]
final class MarkNewPlanTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsToolCalls;

    private Actor $agent;

    private string $chatId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $user = $this->actor();
        $this->agent = $this->newActor();

        $this->chatId = $this->openInbox('Talk', [$user, $this->agent])->id;
    }

    public function test_a_plan_created_in_a_chat_shows_in_the_chat_itself_with_its_title_and_opens_the_plan(): void
    {
        $planId = $this->createPlanInChat();

        $address = route('chats.plans.show', [$this->chatId, $planId], absolute: false);

        $this->get(route('chats.show', $this->chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('entries.items', 1)
            ->where('entries.items.0.text', __('plans.mark.created'))
            ->where('entries.items.0.details.0.value', 'Fix the socket')
            ->where('entries.items.0.isInline', true)
            ->where('entries.items.0.href', $address)
            ->where('entries.items.0.panelHref', $address));
    }

    public function test_a_plan_created_outside_a_run_leaves_no_line(): void
    {
        $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Fix the socket', brief: 'So it stays up.')));

        $this->assertDatabaseCount('chat_marks', 0);
    }

    /**
     * Creates a plan as the agent in a run of the chat, and gives its id.
     */
    private function createPlanInChat(): string
    {
        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));

        $command = new CreatePlanCommand(CreatePlanData::new(title: 'Fix the socket', brief: 'So it stays up.'));

        return $this->asActor($this->agent, fn () => $this->dispatch($command))->id;
    }
}
