<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Publishing\AgentFileInstaller;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Contracts\Inboxes;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Commands\RecordSkillReading\RecordSkillReadingCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Jobs\MarkSkillRead;
use Domain\Skills\Mcp\Tools\ReadSkillTool;
use Domain\Skills\Resources\SkillResource;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Override;

#[CommandTest(RecordSkillReadingCommand::class)]
final class RecordSkillReadingTest extends EngineTestCase
{
    use SeedsToolCalls;

    /**
     * The body.
     */
    private const string BODY = '# Messages';

    /**
     * The newer body.
     */
    private const string NEWER_BODY = '# Newer messages';

    private Actor $user;

    private Actor $agent;

    private string $chatId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->actor();
        $this->agent = $this->newActor();

        $members = [$this->user, $this->agent];

        $this->chatId = $this->domain(Inboxes::class)->create(label: 'Talk', members: $members)->id;
    }

    public function test_a_read_in_a_chat_run_is_marked_once_with_the_skill_s_name_and_opens_its_body(): void
    {
        $skill = $this->skill(self::BODY);

        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));

        $this->read($skill);

        $marks = $this->readMarks();

        $this->assertCount(1, $marks);
        $this->assertSame('Messages', $marks[0]->preview->get());
        $this->assertStringContainsString('Messages', $this->dialogOf($marks[0])->content->get()->html);
    }

    public function test_the_body_that_was_delivered_still_opens_after_the_skill_changed_and_inspect_still_finds_it(): void
    {
        $root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $root]);

        $skill = $this->skill(self::BODY);

        $this->app->make(AgentFileInstaller::class)->install($this->agent, 0);

        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));
        $this->read($skill);
        $this->dispatch(new UpdateSkillCommand($skill->id, UpdateSkillData::new(body: self::NEWER_BODY)));
        $this->read($skill);

        File::deleteDirectory($root);

        $marks = $this->readMarks();
        $first = $this->dialogOf($marks[0]);

        $this->assertCount(2, $marks);
        $this->assertStringNotContainsString('Newer', $first->content->get()->html);
        $this->assertTrue($first->action->isDefined());
    }

    public function test_a_skill_that_is_gone_still_opens_its_body_without_inspect(): void
    {
        $skill = $this->skill(self::BODY);

        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));
        $this->read($skill);
        $this->dispatch(new DeleteSkillCommand($skill->id));

        $dialog = $this->dialogOf($this->readMarks()[0]);

        $this->assertStringContainsString('Messages', $dialog->content->get()->html);
        $this->assertTrue($dialog->action->isEmpty());
    }

    public function test_a_script_in_a_skill_s_body_is_never_drawn_as_markup(): void
    {
        $skill = $this->skill("# Messages\n\n<script>alert(1)</script>");

        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));

        $this->read($skill);

        $html = $this->dialogOf($this->readMarks()[0])->content->get()->html;

        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_a_read_outside_a_run_still_counts_and_marks_nothing(): void
    {
        $skill = $this->skill(self::BODY);

        $this->read($skill);

        $this->assertDatabaseHas('skill_readers', [
            'skill_id' => $skill->id,
            'actor_id' => $this->agent->getKey(),
        ]);

        $this->get("/chats/{$this->chatId}")->assertInertia(
            fn (AssertableInertia $page) => $page->has('entries.items', 0),
        );
    }

    /**
     * A skill named Messages with the body.
     */
    private function skill(string $body): SkillResource
    {
        return $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(name: 'Messages', description: 'Read before answering messages.', body: $body),
            ),
        );
    }

    /**
     * Reads the skill with the tool, as the agent.
     */
    private function read(SkillResource $skill): void
    {
        $this->asActor(
            $this->agent,
            fn () => JournalServer::tool(ReadSkillTool::class, ['skill' => $skill->id])->assertHasNoErrors(),
        );
    }

    /**
     * The marks of skill reads in the chat, the first first.
     *
     * @return list<ChatMark>
     */
    private function readMarks(): array
    {
        return array_values(array_filter(
            ChatMark::query()->inInbox($this->chatId)->firstUpTo(20)->get()->all(),
            static fn (ChatMark $mark): bool => $mark->mark_key->getOrElse('') === MarkSkillRead::KEY,
        ));
    }

    /**
     * What the mark opens.
     */
    private function dialogOf(ChatMark $mark): MarkDialogData
    {
        return $this->app->make(MarkRegistry::class)->read($mark);
    }
}
