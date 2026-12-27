<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Integrations\Commands\RefuseIntegrationChange\RefuseIntegrationChangeCommand;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Enums\IntegrationChangeStatus;
use Domain\Integrations\Models\IntegrationCall;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(RefuseIntegrationChangeCommand::class)]
final class RefuseIntegrationChangeTest extends EngineTestCase
{
    use SeedsChanges;

    public function test_nothing_is_sent_and_the_agent_is_told(): void
    {
        Http::fake();

        $change = $this->preparedChange();

        $this->dispatch(new RefuseIntegrationChangeCommand($change->id));

        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($this->chatId)->last(5));

        $this->assertSame(IntegrationChangeStatus::Refused, $change->fresh()->status);
        $this->assertCount(1, $messages);

        $call = IntegrationCall::query()->sole();

        $this->assertSame(CallOutcome::Denied, $call->outcome);
        $this->assertSame('Create an alert', $call->action);
        $this->assertSame($this->agent->actorId(), $call->actor_id);
        $this->assertSame($this->chatId, $call->inbox_id->get());

        Http::assertNothingSent();
    }
}
