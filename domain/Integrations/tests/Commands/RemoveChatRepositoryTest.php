<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Integrations\Commands\RemoveChatRepository\RemoveChatRepositoryCommand;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveChatRepositoryCommand::class)]
final class RemoveChatRepositoryTest extends EngineTestCase
{
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_every_user_takes_a_repository_off_the_list(): void
    {
        $chatId = $this->chatOf($this->bob, $this->ada);

        foreach ([$this->ada, $this->bob, $this->newActor()] as $user) {
            $line = $this->listIn($chatId, 'acme/shop');
            $address = ReaderActionAddress::of(RemoveChatRepositoryCommand::class, $line->id);

            $this->actingAs($user)->post($address)->assertRedirect();
            $this->assertFalse(ChatRepository::query()->listedIn($chatId)->exists());
        }
    }
}
