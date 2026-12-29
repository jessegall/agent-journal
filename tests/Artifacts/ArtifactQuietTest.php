<?php

declare(strict_types=1);

namespace Tests\Artifacts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\RecordReference;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\RecordActionsData;
use App\Http\Dialogs\ShareRecordDialog;
use App\Http\Live\RecordsChanged;
use App\Mcp\JournalServer;
use Domain\Artifacts\Commands\DeleteArtifact\DeleteArtifactCommand;
use Domain\Artifacts\Data\ArtifactActionsData;
use Domain\Artifacts\Mcp\Tools\PublishArtifactTool;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Chat\Models\ChatMark;
use Domain\Comments\Tests\Support\SeedsComments;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Closure;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

#[WalkerTest]
final class ArtifactQuietTest extends EngineTestCase
{
    use PublishesArtifacts;
    use SeedsAccounts;
    use SeedsComments;
    use SeedsInbox;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Queue::fake([StartWithNotice::class]);
    }

    public function test_a_change_of_an_artifact_is_told_by_name_only_to_who_may_read_it(): void
    {
        $first = $this->actor();
        $agent = $this->agentActor();
        $second = $this->newActor();

        Event::fake([RecordsChanged::class]);

        $id = $this->artifactOf($agent)->id;
        $told = [];

        foreach (Event::dispatched(RecordsChanged::class) as [$change]) {
            if (str_ends_with($change->group, "@artifact:{$id}")) {
                array_push($told, ...$change->userIds);
            }
        }

        $this->assertContains($first->actorId(), $told);
        $this->assertNotContains($second->actorId(), $told);
    }

    public function test_the_page_of_a_chat_names_a_docked_artifact_only_for_who_may_read_it(): void
    {
        $first = $this->actor();
        $agent = $this->agentActor();
        $second = $this->newActor();
        $inbox = $this->openInbox('Shop', [$first, $second, $agent]);

        $this->workInRun($agent, $inbox->id);

        $id = $this->artifactOf($agent)->id;

        foreach ([[$first, true], [$second, false]] as [$viewer, $isNamed]) {
            $this->actingAs($viewer);
            $this->current()->actAs($viewer);
            $this->forgetSharedServices();

            $page = (string) $this->get(route('chats.show', ['inbox' => $inbox->id]))->getContent();

            $this->assertSame($isNamed, str_contains($page, "@artifact:{$id}"));
        }
    }

    public function test_a_deleted_artifact_leaves_no_line_of_it_or_its_comments_in_a_chat(): void
    {
        $first = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->openInbox('Shop', [$first, $agent]);

        $this->workInRun($agent, $inbox->id);

        $id = $this->artifactOf($agent)->id;
        $record = RecordReference::to(Artifact::class, $id)->toText();
        $comment = $this->commentOf($first, $record, 'Hidden words');

        $this->assertTrue(ChatMark::query()->inInbox($inbox->id)->exists());

        $this->dispatch(new DeleteArtifactCommand($id));

        $records = [$record, "comment:{$comment->id}"];

        $this->assertSame(0, ChatMark::query()->forRecords($records)->count());
    }

    public function test_a_reader_is_offered_neither_change_nor_sharing(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $reader = $this->newActor();
        $id = $this->artifactOf($agent)->id;
        $record = "artifact:{$id}";

        $this->dispatch(new ShareRecordCommand($record, Audience::ofActor($reader->actorId())));

        $ofUser = $this->actionsFor($user, $id);
        $ofReader = $this->actionsFor($reader, $id);

        $this->assertCount(1, $ofUser->forms);
        $this->assertTrue($ofUser->delete->isDefined());
        $this->assertSame([], $ofReader->forms);
        $this->assertTrue($ofReader->delete->isEmpty());
        $this->actingAs($reader);
        $this->current()->actAs($reader);
        $this->forgetSharedServices();
        $this->assertDialogNotFound(
            route('artifacts.show', $id, false),
            DialogReferenceData::forRecord(ShareRecordDialog::class, $record),
        );
    }

    public function test_a_stranger_gets_one_answer_for_a_hidden_and_a_missing_artifact(): void
    {
        $this->actor();
        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;
        $this->actor();
        $stranger = $this->agentActor();
        $answers = [];

        foreach ([$id, '01jzzzzzzzzzzzzzzzzzzzzzzz'] as $asked) {
            $answers[] = $this->asActor($stranger, static function () use ($asked): string {
                $response = JournalServer::tool(PublishArtifactTool::class, [
                    'artifact' => $asked,
                    'basedOn' => 1,
                    'files' => [],
                ]);
                $content = Closure::bind(fn (): array => $this->content(), $response, $response::class);

                return implode(' ', $content());
            });
        }

        $this->assertSame($answers[1], $answers[0]);
    }

    private function actionsFor(Actor $viewer, string $id): RecordActionsData
    {
        return $this->asActor($viewer, static fn (): RecordActionsData => ArtifactActionsData::fromArtifact(
            Artifact::query()->findOrFail($id),
        ));
    }
}
