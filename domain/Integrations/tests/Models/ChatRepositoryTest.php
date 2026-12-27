<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Models;

use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\ChatRepository;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Data\CreateProjectData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatRepository::class)]
final class ChatRepositoryTest extends EngineTestCase
{
    private const string MIGRATION = 'domain/Integrations/database/migrations/'
        .'2027_02_02_110000_keep_the_server_of_a_repository.php';

    private string $userId = '';

    private string $chatId = '';

    protected function setUp(): void
    {
        parent::setUp();

        $user = $this->actor();

        $this->userId = $user->actorId();
        $this->chatId = $this->domain(InboxesApi::class)->createFor($user, 'Work', [$user])->id;
    }

    public function test_a_repository_stands_once_on_the_list_and_covers_itself_alone(): void
    {
        foreach (['acme/site', 'Acme/Site'] as $repository) {
            $this->seedAsCommand(fn () => ChatRepository::create($this->chatId, $this->userId, self::at($repository)));
        }

        $this->assertDatabaseCount('chat_repositories', 1);
        $this->assertTrue($this->covers('github.com', 'acme/site'));
        $this->assertFalse($this->covers('github.com', 'acme/tools'));
        $this->assertFalse($this->covers('git.example.com', 'acme/site'));
    }

    public function test_a_line_for_a_whole_owner_covers_each_repository_of_that_owner_on_that_server(): void
    {
        foreach ([1, 2] as $time) {
            $this->seedAsCommand(fn () => ChatRepository::createForOwner(
                $this->chatId,
                $this->userId,
                'github.com',
                'Acme',
            ));
        }

        $this->assertDatabaseCount('chat_repositories', 1);
        $this->assertTrue($this->covers('github.com', 'acme/made-later'));
        $this->assertFalse($this->covers('github.com', 'acme-other/site'));
        $this->assertFalse($this->covers('git.example.com', 'acme/site'));
    }

    #[WritesRecords('the address of a repository on another server as an older version kept it')]
    public function test_the_update_gives_a_repository_on_another_server_its_port_and_capitals_back(): void
    {
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Site')));

        $this->domain(ProjectsApi::class)->changeRemote($project->id, 'https://git.example.com:3000/Team/Site.git');

        $github = $this->seedAsCommand(
            fn () => ChatRepository::create($this->chatId, $this->userId, self::at('acme/site')),
        );
        $kept = $this->seedAsCommand(fn () => ChatRepository::create(
            $this->chatId,
            $this->userId,
            RepositoryAddress::on('git.example.com', 'team/site')->get(),
            new Some($project->id),
        ));
        $other = $this->seedAsCommand(fn () => ChatRepository::create(
            $this->chatId,
            $this->userId,
            RepositoryAddress::on('git.example.com', 'team/tools')->get(),
            new Some($project->id),
        ));

        $migration = require base_path(self::MIGRATION);

        $migration->down();
        $migration->up();

        $this->assertSame(
            ['acme/site', 'git.example.com:3000/Team/Site', 'git.example.com/team/tools'],
            array_map(
                static fn (ChatRepository $line): string => $line->refresh()->address()->get()->displayName(),
                [$github, $kept, $other],
            ),
        );
    }

    /**
     * Whether the repository falls under a line of the chat.
     */
    private function covers(string $host, string $repository): bool
    {
        $address = RepositoryAddress::on($host, $repository)->get();

        return ChatRepository::query()->forChat($this->chatId)->covering($address)->exists();
    }

    /**
     * The address of the repository on GitHub.
     */
    private static function at(string $repository): RepositoryAddress
    {
        return RepositoryAddress::on('github.com', $repository)->get();
    }
}
