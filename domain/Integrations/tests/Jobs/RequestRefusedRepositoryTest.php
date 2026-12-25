<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Jobs\RequestRefusedRepository;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Illuminate\Contracts\Bus\Dispatcher;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RequestRefusedRepository::class)]
final class RequestRefusedRepositoryTest extends EngineTestCase
{
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_the_user_is_asked_once_for_what_their_account_reaches_and_never_for_a_made_up_name(): void
    {
        $chatId = $this->chatOf($this->ada);

        $this->setIn($chatId, ChatAccountAccess::Chosen);

        $this->refuse($chatId, 'acme/made-up');
        $this->assertSame(0, RepositoryRequest::query()->count());

        $this->refuse($chatId, self::READABLE_REPOSITORY);
        $this->refuse($chatId, self::READABLE_REPOSITORY);

        $request = RepositoryRequest::query()->sole();

        $this->assertSame($chatId, $request->inbox_id);
        $this->assertFalse($request->is_for_others);
        $this->assertCount(1, $request->waitingRepositories());
    }

    public function test_nobody_is_asked_for_an_account_that_is_off_or_a_repository_the_user_took_off_the_list(): void
    {
        $off = $this->chatOf($this->ada);

        $this->setIn($off, ChatAccountAccess::Off);
        $this->refuse($off, self::READABLE_REPOSITORY);

        $chatId = $this->chatOf($this->ada);

        $this->setIn($chatId, ChatAccountAccess::Chosen);
        $this->listIn($chatId, self::READABLE_REPOSITORY);
        $this->seedAsCommand(fn () => ChatRepository::query()->sole()->remove($this->ada));
        $this->refuse($chatId, self::READABLE_REPOSITORY);

        $this->assertSame(0, RepositoryRequest::query()->count());
    }

    /**
     * Runs what follows once the agent was refused the repository in the chat.
     */
    private function refuse(string $chatId, string $repository): void
    {
        $refused = new RequestRefusedRepository($this->agent->actorId(), [$chatId], $repository);

        $this->app->make(Dispatcher::class)->dispatchSync($refused);
    }
}
