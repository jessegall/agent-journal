<?php

declare(strict_types=1);

namespace Tests\Artifacts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Http\Data\DialogReferenceData;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Chat\Http\Dialogs\MarkDialog;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ShownToolCallReader;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Comments\Tests\Support\SeedsComments;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\ReloadRequest;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShownToolCallReader::class)]
final class ArtifactToolCallTest extends EngineTestCase
{
    use PublishesArtifacts;
    use SeedsAccounts;
    use SeedsComments;
    use SeedsInbox;
    use SeedsToolCalls;

    private const string TITLE = 'Plan for the new shop';

    private const string PUBLISH = 'mcp__journal__artifacts_publish';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Queue::fake([StartWithNotice::class]);
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function callsAboutAnArtifact(): array
    {
        return [
            'publish by id' => ['publish', false],
            'search hit' => ['search', false],
            'search hit of a comment' => ['comment', false],
            'create without a record yet' => ['create', true],
        ];
    }

    #[DataProvider('callsAboutAnArtifact')]
    public function test_a_call_holds_what_it_was_given_only_for_who_may_read_the_record(
        string $call,
        bool $isWithheldFromAll,
    ): void {
        $first = $this->actor();
        $agent = $this->agentActor();
        $second = $this->newActor();
        $chat = $this->openInbox('Shop', [$first, $second, $agent]);
        $id = $this->artifactOf($agent, self::TITLE)->id;
        $runId = $this->startChatRun($agent, $chat->id);

        $this->finishCall($runId, $call, $id, $first);

        $filters = DriverRunFilters::bySubjects(InboxSubject::of($chat->id));
        $calls = $this->app->make(DriverRunStore::class)->toolCallsOf($filters, ToolType::cases());
        $shown = $this->app->make(ShownToolCallReader::class);

        $this->assertSame(! $isWithheldFromAll, $this->holdsTitle($shown->shownTo($first, $calls)[0]));
        $this->assertFalse($this->holdsTitle($shown->shownTo($second, $calls)[0]));
    }

    public function test_the_activity_of_a_chat_gives_an_owner_without_the_record_the_words_alone(): void
    {
        $first = $this->actor();
        $agent = $this->agentActor();
        $owner = $this->makeOwner($this->newActor());
        $chat = $this->openInbox('Shop', [$first, $agent]);
        $id = $this->artifactOf($agent, self::TITLE)->id;
        $runId = $this->startChatRun($agent, $chat->id);

        $this->finishCall($runId, 'publish', $id, $first);
        $this->actAs($owner);

        $this->get(route('chats.activity', ['inbox' => $chat->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.0.label')
            ->where('items.0.line', null)
            ->where('items.0.input', null)
            ->where('items.0.output', null));
    }

    public function test_the_dialog_of_a_step_gives_what_the_call_holds_only_to_who_may_read_the_record(): void
    {
        $first = $this->actor();
        $agent = $this->agentActor();
        $second = $this->newActor();
        $chat = $this->openInbox('Shop', [$first, $second, $agent]);
        $id = $this->artifactOf($agent, self::TITLE)->id;
        $runId = $this->startChatRun($agent, $chat->id);

        $this->finishCall($runId, 'publish', $id, $first);

        $dialog = DialogReferenceData::forRecord(MarkDialog::class, ChatMark::query()->inInbox($chat->id)->sole()->id);

        $this->assertDialog("/chats/{$chat->id}", $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.input', str_contains(?, self::TITLE)));

        $this->actAs($second);

        $this->assertDialog("/chats/{$chat->id}", $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.input', null)
            ->where('dialog.output', null));
    }

    public function test_the_work_of_a_child_agent_gives_what_a_call_holds_only_to_who_may_read_the_record(): void
    {
        Queue::fake();

        $first = $this->actor();
        $second = $this->newActor();
        $accountId = $this->codexAccount('Agents');
        $parent = $this->agentOn($accountId);
        $child = $this->agentOn($accountId);
        $chat = $this->openInbox('Talk', [$first, $second, $parent]);
        $inbox = $this->openInbox('Routes', [$parent, $child]);
        $data = AssignmentReceiptData::new(InboxSubject::of($chat->id), hash('sha256', 'a'), hash('sha256', 'b'));
        $assign = new AssignAgentCommand($parent->id, $child->id, $inbox->id, 'Read the routes.', $data);

        $this->asActor($parent, fn () => $this->dispatch($assign));

        $id = $this->artifactOf($child, self::TITLE)->id;
        $runId = $this->startChatRun($child, $inbox->id);
        $input = ['artifact' => $id, 'title' => self::TITLE];

        $this->finishTool($runId, 'call-1', $input, ['id' => $id], self::PUBLISH, ToolType::Journal);
        $this->actAs($second);

        $address = ['inbox' => $chat->id, 'record' => $child->id];
        $activity = $this->get(route('chats.subagents.activity', $address));

        $activity->assertInertia(fn (AssertableInertia $page) => $page
            ->where('childActivity.0.words', static fn (string $words): bool => ! str_contains($words, self::TITLE))
            ->where('childActivity.0.opensToCall', false));

        $page = $activity->viewData('page');
        $key = $activity->inertiaProps('childActivity.0.key');
        $href = route('chats.subagents.activity', [...$address, 'call' => $key]);
        $reload = new ReloadRequest($href, $page['component'], $page['version'], only: 'childCalls');

        $reload()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('childCalls.0.input', 'null')
            ->where('childCalls.0.output', null));
    }

    private function finishCall(string $runId, string $call, string $id, Actor $user): void
    {
        [$tool, $input, $output] = match ($call) {
            'publish' => [self::PUBLISH, ['artifact' => $id, 'change' => self::TITLE], ['id' => $id]],
            'search' => ['mcp__journal__search', ['words' => 'shop'], [
                ['record' => "artifact:{$id}", 'title' => self::TITLE],
            ]],
            'comment' => ['mcp__journal__search', ['words' => 'shop'], [$this->commentHit($user, $id)]],
            'create' => ['mcp__journal__artifacts_create', ['title' => self::TITLE], ['refused' => self::TITLE]],
        };

        $this->finishTool($runId, 'call-1', $input, $output, $tool, ToolType::Journal);
    }

    /**
     * A search hit of a comment on the artifact.
     *
     * @return array{record: string, title: string}
     */
    private function commentHit(Actor $user, string $id): array
    {
        $comment = $this->commentOf($user, "artifact:{$id}", self::TITLE);

        return ['record' => "comment:{$comment->id}", 'title' => self::TITLE];
    }

    private function holdsTitle(DriverRunToolCall $call): bool
    {
        return str_contains($call->input.$call->output->getOrElse(''), self::TITLE);
    }

    private function actAs(Actor $viewer): void
    {
        $this->actingAs($viewer);
        $this->current()->actAs($viewer);
        $this->forgetSharedServices();
    }
}
