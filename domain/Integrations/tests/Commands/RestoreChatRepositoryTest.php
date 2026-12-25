<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Integrations\Commands\RemoveChatRepository\RemoveChatRepositoryCommand;
use Domain\Integrations\Commands\RestoreChatRepository\RestoreChatRepositoryCommand;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RestoreChatRepositoryCommand::class)]
final class RestoreChatRepositoryTest extends EngineTestCase
{
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_only_who_took_it_off_or_put_it_there_puts_a_repository_back(): void
    {
        $chatId = $this->chatOf($this->bob, $this->ada);
        $line = $this->listIn($chatId, 'acme/shop');
        $address = ReaderActionAddress::of(RestoreChatRepositoryCommand::class, $line->id);

        $this->asActor($this->ada, fn () => $this->dispatch(new RemoveChatRepositoryCommand($line->id)));

        $this->withExceptionHandling()->actingAs($this->bob)->post($address)->assertNotFound();
        $this->assertFalse(ChatRepository::query()->listedIn($chatId)->exists());

        $this->actingAs($this->ada)->post($address)->assertRedirect();
        $this->assertTrue(ChatRepository::query()->listedIn($chatId)->exists());
    }
}
