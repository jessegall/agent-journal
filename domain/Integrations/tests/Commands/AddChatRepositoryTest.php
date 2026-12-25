<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\AddChatRepository\AddChatRepositoryCommand;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AddChatRepositoryCommand::class)]
final class AddChatRepositoryTest extends EngineTestCase
{
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_an_address_and_a_whole_owner_come_on_the_list_once(): void
    {
        $chatId = $this->chatOf($this->ada);

        $this->listIn($chatId, 'https://github.com/Acme/Shop.git');
        $this->listIn($chatId, 'acme/shop');
        $this->listIn($chatId, 'Acme-Tools', isWholeOwner: true);

        $lines = ChatRepository::query()->listedIn($chatId)->oldest('id')->get();

        $this->assertSame(['acme', 'acme-tools'], $lines->pluck('owner')->all());
        $this->assertSame(['shop', ''], $lines->map(
            static fn (ChatRepository $line): string => $line->name->getOrElse(''),
        )->all());
    }

    public function test_a_text_that_is_no_address_and_one_of_another_server_are_refused(): void
    {
        $chatId = $this->chatOf($this->ada);

        foreach (['shop', 'https://example.org/acme/shop', 'acme/shop/tree/main'] as $text) {
            $this->assertThrows(fn () => $this->listIn($chatId, $text), IntegrationAccountRefused::class);
        }

        $this->assertThrows(
            fn () => $this->listIn($this->chatOf($this->bob), 'acme/shop'),
            IntegrationAccountRefused::class,
        );
    }
}
