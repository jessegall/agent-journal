<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Drivers\JournalTool;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\ToolRefused;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Listeners\MarkToolRefusal;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\MarkSummary;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Contracts\Events\Dispatcher;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkToolRefusal::class)]
final class MarkToolRefusalOfDomainsTest extends EngineTestCase
{
    use SeedsInbox;

    /**
     * A tool whose line shows once its work is done, not at its request.
     */
    private const string SAVE_MEMORY = 'memories_create';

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
        $this->assertSame(JournalTool::hookNameOf(self::SAVE_MEMORY), $mark->subject->get());
        $this->assertSame(__('chat.mark_summary.request_refused'), $mark->details->toArray()[0]['value']);

        $summaries = $this->app->make(MarkSummary::class);
        [$shown] = $summaries->publicDetails($mark->asResource());

        $this->assertSame(__('chat.mark_summary.request_refused'), $shown->value);
        $this->assertNotSame($mark->text(), $summaries->title($mark->text(), $mark->calledTool()));
    }

    /**
     * A chat of the signed-in actor, by its id.
     */
    private function chat(): string
    {
        return $this->openInbox('Talk', [$this->actor()])->id;
    }

    /**
     * Where a run of the signed-in actor in the chat comes from.
     */
    private function originIn(string $chatId): RunOrigin
    {
        return $this->workInRun($this->current()->actor(), $chatId)->origin();
    }
}
