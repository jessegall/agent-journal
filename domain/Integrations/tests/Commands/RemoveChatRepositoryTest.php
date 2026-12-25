<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Integrations\Commands\RemoveChatRepository\RemoveChatRepositoryCommand;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RemoveChatRepositoryCommand::class)]
final class RemoveChatRepositoryTest extends EngineTestCase
{
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_who_put_it_there_and_the_owner_of_the_chat_take_a_repository_off_the_list(): void
    {
        $chatId = $this->chatOf($this->bob, $this->ada);

        foreach ([$this->ada, $this->bob] as $user) {
            $line = $this->listIn($chatId, 'acme/shop');
            $address = ReaderActionAddress::of(RemoveChatRepositoryCommand::class, $line->id);

            $this->withExceptionHandling()->actingAs($this->newActor())->post($address)->assertNotFound();
            $this->assertTrue(ChatRepository::query()->listedIn($chatId)->exists());

            $this->actingAs($user)->post($address)->assertRedirect();
            $this->assertFalse(ChatRepository::query()->listedIn($chatId)->exists());
        }
    }
}
