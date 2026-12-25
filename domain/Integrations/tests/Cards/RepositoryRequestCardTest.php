<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Cards;

use App\Engine\Actors\Contracts\Actor;
use Closure;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Integrations\Commands\CreateRepositoryRequest\CreateRepositoryRequestCommand;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Http\RepositoryRequestCard;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RepositoryRequestCard::class)]
final class RepositoryRequestCardTest extends EngineTestCase
{
    use SeedsChatAccounts;

    /**
     * The card in the conversation.
     */
    private const string CARD = 'entries.items.0.card';

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_the_chat_shows_the_repository_that_waits_and_that_it_was_answered_after_a_deny(): void
    {
        $chatId = $this->chatOf($this->ada);

        $this->requestAsAgent($chatId, 'acme/shop');

        $page = $this->chatFor($this->ada, $chatId, static fn (AssertableInertia $page) => $page
            ->where(self::CARD.'.title', __('integrations.repository_request.title'))
            ->where(self::CARD.'.status', RecordCardStatus::Waiting->value)
            ->where(self::CARD.'.badge.label', __('chat.card_value.waits_for_you'))
            ->where(self::CARD.'.decision.repositories.0.repository', 'acme/shop'));

        $deny = $page->inertiaProps(self::CARD.'.decision.repositories.0.answers.0.href');

        $this->post($deny)->assertSessionHasNoErrors();

        $this->chatFor($this->ada, $chatId, static fn (AssertableInertia $page) => $page
            ->where(self::CARD.'.status', RecordCardStatus::Ended->value)
            ->where(self::CARD.'.badge.label', __('integrations.repository_request.answered'))
            ->where(self::CARD.'.decision.repositories', []));
    }

    public function test_another_reader_of_the_chat_sees_for_whom_it_waits_and_no_answers(): void
    {
        $chatId = $this->chatOf($this->bob, $this->ada);

        $this->requestAsAgent($chatId, 'acme/shop');

        $this->chatFor($this->bob, $chatId, static fn (AssertableInertia $page) => $page
            ->where(self::CARD.'.status', RecordCardStatus::Waiting->value)
            ->where(self::CARD.'.decision.repositories', []));
    }

    /**
     * The page of the chat as the user opens it.
     *
     * @param  Actor  $user
     * @param  string  $chatId
     * @param  Closure(AssertableInertia): AssertableInertia  $expected
     * @return TestResponse
     */
    private function chatFor(Actor $user, string $chatId, Closure $expected): TestResponse
    {
        return $this->actingAs($user)->get("/chats/{$chatId}")->assertInertia($expected);
    }

    /**
     * Has the user of the account asked for the repository, as when the agent was refused it.
     */
    private function requestAsAgent(string $chatId, string $repository): void
    {
        $waiting = RequestedRepositoryData::waiting(RepositoryAddress::on('github.com', $repository)->get(), true);
        $command = new CreateRepositoryRequestCommand($this->account->id, $chatId, $waiting);

        $this->asActor($this->agent, fn () => $this->dispatch($command));
    }
}
