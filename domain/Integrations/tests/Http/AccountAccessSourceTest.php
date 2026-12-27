<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Data\AgentAccessLineData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Http\AccountAccessSource;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AccountAccessSource::class)]
final class AccountAccessSourceTest extends EngineTestCase
{
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_an_account_that_opens_every_repository_is_named_and_its_user_limits_it(): void
    {
        $chatId = $this->chatOf($this->ada, $this->bob);

        $this->assertSame([], $this->accessesFor($this->ada, $chatId));

        $this->setIn($chatId, ChatAccountAccess::All);

        $line = $this->accessesFor($this->ada, $chatId)[0];

        $this->assertSame($this->account->title(), $line->title);

        $this->actingAs($this->ada)->post($line->action->get()->href->get())->assertRedirect();

        $this->assertTrue($this->accessesFor($this->ada, $chatId)[0]->action->isEmpty());
    }

    public function test_somebody_else_sees_the_account_and_cannot_limit_it(): void
    {
        $chatId = $this->chatOf($this->ada, $this->bob);

        $this->setIn($chatId, ChatAccountAccess::All);

        $this->assertTrue($this->accessesFor($this->bob, $chatId)[0]->action->isEmpty());
    }

    /**
     * What the agents of the chat work with, as the user sees it.
     *
     * @param  Actor  $viewer
     * @param  string  $chatId
     * @return list<AgentAccessLineData>
     */
    private function accessesFor(Actor $viewer, string $chatId): array
    {
        return $this->app->make(AccountAccessSource::class)->accessesIn($chatId, $viewer);
    }
}
