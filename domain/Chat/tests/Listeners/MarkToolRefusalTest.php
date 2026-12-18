<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\Events\ToolRefused;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Listeners\MarkToolRefusal;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Str;

#[ListenerTest(MarkToolRefusal::class)]
final class MarkToolRefusalTest extends EngineTestCase
{
    /**
     * A tool whose line shows once its work is done, not at its request.
     */
    private const string SAVE_MEMORY = 'memories_create';

    /**
     * A tool whose line shows at its request.
     */
    private const string CREATE_TASK = 'tasks_create';

    /**
     * The reason the tool was refused.
     */
    private const string REASON = 'refused';

    public function test_a_refused_tool_whose_request_shows_no_line_writes_request_refused_in_the_chat(): void
    {
        $chatId = $this->chat();
        $origin = $this->originIn($chatId);

        $this->app->make(Dispatcher::class)->dispatch(new ToolRefused(self::SAVE_MEMORY, $origin, self::REASON));

        $mark = ChatMark::query()->inInbox($chatId)->sole();

        $this->assertSame(ChatMarkType::Refused, $mark->type);
        $this->assertSame(self::SAVE_MEMORY, $mark->subject);
        $this->assertSame(__('chat.mark_summary.request_refused'), $mark->details->toArray()[0]['value']);
    }

    public function test_a_refused_tool_whose_request_shows_its_own_line_writes_nothing_more(): void
    {
        $chatId = $this->chat();
        $origin = $this->originIn($chatId);

        $this->app->make(Dispatcher::class)->dispatch(new ToolRefused(self::CREATE_TASK, $origin, self::REASON));

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $chatId]);
    }

    public function test_a_refusal_of_a_run_whose_chat_is_gone_writes_nothing(): void
    {
        $this->actor();

        $origin = $this->originIn((string) Str::ulid());

        $this->app->make(Dispatcher::class)->dispatch(new ToolRefused(self::SAVE_MEMORY, $origin, self::REASON));

        $this->assertDatabaseCount('chat_marks', 0);
    }

    /**
     * A chat of the signed-in actor, by its id.
     */
    private function chat(): string
    {
        return $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor()])->id;
    }

    /**
     * Where a run of the signed-in actor in the chat comes from.
     */
    private function originIn(string $chatId): RunOrigin
    {
        $run = $this->workInRun($this->current()->actor(), $chatId);

        return RunOrigin::of($run);
    }
}
