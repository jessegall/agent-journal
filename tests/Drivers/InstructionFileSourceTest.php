<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Dto\PublishedInstructionFile;
use App\Engine\Instructions\InstructionFileSource;
use App\Engine\Publishing\AgentFileInstaller;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Enums\PublicationRoot;
use App\Engine\Publishing\PublishedFileReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Commands\DeleteUserInstruction\DeleteUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;

/**
 * What an agent's AGENTS.md holds when a change publishes by itself, while agents edit the pieces too.
 */
#[EngineTest(InstructionFileSource::class)]
final class InstructionFileSourceTest extends EngineTestCase
{
    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $this->root]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_an_agents_edit_waits_for_review_while_a_users_edit_goes_through(): void
    {
        $this->actor();

        $tone = $this->piece('tone-v1');
        $style = $this->piece('style-v1');
        $agent = $this->agentWithFiles();

        $this->asActor($agent, fn () => $this->change($tone, 'tone-v2'));

        $this->change($style, 'style-v2');

        $this->publish($agent, PublicationMode::Automatically);

        $this->assertStringContainsString('tone-v1', $this->textInUse($agent, $tone));
        $this->assertStringContainsString('style-v2', $this->textInUse($agent, $style));

        $this->publish($agent, PublicationMode::ByHand);

        $this->assertStringContainsString('tone-v2', $this->textInUse($agent, $tone));

        $this->publish($agent, PublicationMode::Automatically);

        $this->assertStringContainsString('tone-v2', $this->textInUse($agent, $tone));
    }

    public function test_a_piece_an_agent_added_stays_out_until_a_user_reviewed_it(): void
    {
        $this->actor();

        $agent = $this->agentWithFiles();
        $added = $this->asActor($agent, fn () => $this->piece('added'));

        $this->publish($agent, PublicationMode::Automatically);

        $this->assertSame('', $this->textInUse($agent, $added));

        $this->publish($agent, PublicationMode::ByHand);

        $this->assertStringContainsString('added', $this->textInUse($agent, $added));
    }

    public function test_a_piece_an_agent_deleted_stays_until_a_user_reviewed_it(): void
    {
        $this->actor();

        $byAgentInstructionId = $this->piece('kept');
        $byUserInstructionId = $this->piece('gone');
        $agent = $this->agentWithFiles();

        $this->asActor($agent, fn () => $this->dispatch(new DeleteUserInstructionCommand($byAgentInstructionId)));

        $this->dispatch(new DeleteUserInstructionCommand($byUserInstructionId));

        $this->publish($agent, PublicationMode::Automatically);

        $this->assertStringContainsString('kept', $this->textInUse($agent, $byAgentInstructionId));
        $this->assertSame('', $this->textInUse($agent, $byUserInstructionId));

        $this->publish($agent, PublicationMode::ByHand);

        $this->assertSame('', $this->textInUse($agent, $byAgentInstructionId));
    }

    /**
     * An agent with a first version of its files in use.
     */
    private function agentWithFiles(): Actor
    {
        $actors = $this->domain(ActorsApi::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->publish($agent, PublicationMode::ByHand);

        return $agent;
    }

    /**
     * Publishes the agent's files as they are now, by hand or by themselves.
     */
    private function publish(Actor $agent, PublicationMode $mode): void
    {
        $this->app->make(AgentFileInstaller::class)->install($agent, 0, $mode);
    }

    /**
     * The id of a new piece of instructions with the text, written by whoever acts.
     */
    private function piece(string $body): string
    {
        $data = CreateUserInstructionData::from([
            'name' => 'Piece',
            'body' => $body,
        ]);

        return $this->dispatch(new CreateUserInstructionCommand($data))->id;
    }

    /**
     * Gives the piece another text.
     */
    private function change(string $id, string $body): void
    {
        $this->dispatch(new UpdateUserInstructionCommand($id, UpdateUserInstructionData::from(['body' => $body])));
    }

    /**
     * The piece's text in the version the agent has in use; empty when that version does not hold it.
     */
    private function textInUse(Actor $agent, string $id): string
    {
        $path = PublicationPath::of(PublicationRoot::ProgramHome, 'AGENTS.md');
        $text = $this->app->make(PublishedFileReader::class)->read($agent->getKey(), $path)->getOrElse('');

        return PublishedInstructionFile::fromText($text)->textOf("user/{$id}")->getOrElse('');
    }
}
