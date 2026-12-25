<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Integrations\Commands\TurnOffChatAccount\TurnOffChatAccountCommand;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(TurnOffChatAccountCommand::class)]
final class TurnOffChatAccountTest extends EngineTestCase
{
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_the_owner_of_a_chat_turns_the_account_of_somebody_else_off_from_its_card(): void
    {
        $chatId = $this->chatOf($this->bob, $this->ada);

        $this->setIn($chatId, ChatAccountAccess::All);

        $setId = ChatAccount::query()->forChat($chatId)->sole()->id;
        $address = ReaderActionAddress::of(TurnOffChatAccountCommand::class, $setId);

        $this->withExceptionHandling()->actingAs($this->newActor())->post($address)->assertNotFound();
        $this->assertSame(ChatAccountAccess::All, ChatAccount::query()->findOrFail($setId)->access);

        $this->actingAs($this->bob)->post($address)->assertRedirect();
        $this->assertSame(ChatAccountAccess::Off, ChatAccount::query()->findOrFail($setId)->access);
    }
}
