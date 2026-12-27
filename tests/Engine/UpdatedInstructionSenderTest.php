<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\InstructionComposer;
use App\Engine\Instructions\InstructionFileSource;
use App\Engine\Instructions\UpdatedInstructionSender;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Enums\PublicationRoot;
use App\Engine\Publishing\Events\AgentPublicationVersionSelected;
use App\Engine\Publishing\PublishedFileReader;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdatedInstructionSender::class)]
final class UpdatedInstructionSenderTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The heading of the piece an update ships.
     */
    private const string NEW_PIECE = '=== automations ===';

    private string $root;

    private Actor $agent;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $this->root]);

        $this->actor();

        $this->agent = $this->agentActor();
    }

    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_an_agent_that_runs_gets_the_piece_an_update_ships_while_changes_of_users_wait(): void
    {
        $this->workInRun($this->agent, 'inbox:chat');
        $this->useOlderFiles();

        $this->dispatch(
            new CreateUserInstructionCommand(CreateUserInstructionData::new(name: 'Deploying', body: 'Tag first.')),
        );

        $this->send();

        $text = $this->textInUse();

        $this->assertStringContainsString(self::NEW_PIECE, $text);
        $this->assertStringContainsString("=== house-rules ===\n\nKeep it short.", $text);
        $this->assertStringNotContainsString('Tag first.', $text);
        $this->assertSame('Deploy with care.', $this->read('skills/deploy/SKILL.md'));
    }

    public function test_the_same_instructions_are_sent_only_once(): void
    {
        $this->workInRun($this->agent, 'inbox:chat');
        $this->useOlderFiles();
        $this->send();
        $this->useOlderFiles();

        Event::fake([AgentPublicationVersionSelected::class]);

        $this->send();

        Event::assertNotDispatched(AgentPublicationVersionSelected::class);
    }

    /**
     * Sends what the journal ships now, as every minute.
     */
    private function send(): void
    {
        $this->app->make(UpdatedInstructionSender::class)();
    }

    /**
     * Puts files in use as an older version of the journal wrote them: without a piece, and with one of a user and a skill.
     */
    private function useOlderFiles(): void
    {
        $now = $this->app->make(InstructionComposer::class)->textFor($this->agent);
        $before = Str::before($now, self::NEW_PIECE);
        $after = Str::after(Str::after($now, self::NEW_PIECE), "\n\n=== ");

        $files = [
            AgentFile::of(
                InstructionFileSource::path(),
                "{$before}=== {$after}\n\n=== house-rules ===\n\nKeep it short.",
                PublicationMode::Automatically,
            ),
            AgentFile::of(self::pathOf('skills/deploy/SKILL.md'), 'Deploy with care.', PublicationMode::Automatically),
        ];

        $data = CreatePublicationVersionData::new($files);
        $actorId = $this->agent->actorId();

        $this->app->make(FilePublisher::class)->write($actorId, $data->digest(), $files);
        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, $data));

        $this->assertStringNotContainsString(self::NEW_PIECE, $this->textInUse());
    }

    /**
     * The instructions the agent has in use.
     */
    private function textInUse(): string
    {
        return $this->read(InstructionFileSource::path()->relative);
    }

    /**
     * The text of the file the agent has in use.
     */
    private function read(string $relative): string
    {
        return $this->app->make(PublishedFileReader::class)
            ->read($this->agent->actorId(), self::pathOf($relative))
            ->get();
    }

    /**
     * The path in the driver's home folder.
     */
    private static function pathOf(string $relative): PublicationPath
    {
        return PublicationPath::of(PublicationRoot::DriverHome, $relative);
    }
}
