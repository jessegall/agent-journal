<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Actions\ReaderActionAddress;
use Domain\Integrations\Commands\AskForChatRepository\AskForChatRepositoryCommand;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\NotificationsDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(NotificationsDomain::class)]
#[TestSubject(AskForChatRepositoryCommand::class)]
final class AskForChatRepositoryTest extends EngineTestCase
{
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_who_writes_in_the_chat_asks_once_for_the_account_a_project_was_connected_with(): void
    {
        $chatId = $this->chatOf($this->bob);
        $address = RepositoryAddress::on('github.com', 'acme/shop')->get();

        $this->connectProject('acme/shop');

        $line = $this->seedAsCommand(fn () => ChatRepository::create($chatId, $this->bob->actorId(), $address));
        $ask = ReaderActionAddress::of(AskForChatRepositoryCommand::class, $line->id);

        $this->withExceptionHandling()->actingAs($this->newActor())->post($ask)->assertNotFound();
        $this->assertSame(0, RepositoryRequest::query()->count());

        $this->actingAs($this->bob)->post($ask)->assertRedirect();
        $this->actingAs($this->bob)->post($ask)->assertRedirect();

        $request = RepositoryRequest::query()->sole();

        $this->assertTrue($request->is_for_others);
        $this->assertSame($this->account->id, $request->account_id);
        $this->assertSame(1, Notification::query()->count());
    }
}
