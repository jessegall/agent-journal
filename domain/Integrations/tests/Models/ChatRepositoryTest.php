<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Models;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\ChatRepository;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ChatRepository::class)]
final class ChatRepositoryTest extends EngineTestCase
{
    private string $userId = '';

    private string $chatId = '';

    protected function setUp(): void
    {
        parent::setUp();

        $user = $this->actor();

        $this->userId = $user->actorId();
        $this->chatId = $this->domain(InboxesApi::class)->create(label: 'Work', members: [$user])->id;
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
