<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Cards;

use App\Engine\Actors\Contracts\Actor;
use Closure;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Chat\Support\ChatTabReader;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Commands\CreateRepositoryRequest\CreateRepositoryRequestCommand;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\RepositoryAnswer;
use Domain\Integrations\Http\RepositoryRequestCard;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RepositoryRequestCard::class)]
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

    #[TestWith([0, RepositoryAnswer::Denied, 'title'])]
    #[TestWith([1, RepositoryAnswer::OneChat, 'title_allowed'])]
    public function test_the_chat_shows_the_repository_that_waits_and_what_was_answered(
        int $button,
        RepositoryAnswer $given,
        string $title,
    ): void {
        $chatId = $this->chatOf($this->ada);

        $this->requestAsAgent($chatId, 'acme/shop');

        $page = $this->chatFor($this->ada, $chatId, static fn (AssertableInertia $page) => $page
            ->where(self::CARD.'.title', __('integrations.repository_request.title'))
            ->where(self::CARD.'.status', RecordCardStatus::Waiting->value)
            ->where(self::CARD.'.badge.label', __('chat.card_value.waits_for_you'))
            ->where(self::CARD.'.decision.repositories.0.repository', 'acme/shop')
            ->where(self::CARD.'.decision.decided', []));

        $href = $page->inertiaProps(self::CARD.".decision.repositories.0.answers.{$button}.href");

        $this->post($href)->assertSessionHasNoErrors();

        $this->chatFor($this->ada, $chatId, static fn (AssertableInertia $page) => $page
            ->where(self::CARD.'.status', RecordCardStatus::Ended->value)
            ->where(self::CARD.'.title', __("integrations.repository_request.{$title}"))
            ->where(self::CARD.'.badge.label', $given->label())
            ->where(self::CARD.'.decision.repositories', [])
            ->where(self::CARD.'.decision.decided', [[
                'repository' => 'acme/shop',
                'decision' => $given->label(),
            ]]));
    }

    public function test_the_title_stays_while_one_repository_waits_beside_one_that_was_allowed(): void
    {
        $chatId = $this->chatOf($this->ada);

        $this->requestAsAgent($chatId, 'acme/shop');
        $this->requestAsAgent($chatId, 'acme/tools');

        $this->listIn($chatId, 'acme/shop');

        $this->chatFor($this->ada, $chatId, static fn (AssertableInertia $page) => $page
            ->where(self::CARD.'.title', __('integrations.repository_request.title'))
            ->where(self::CARD.'.badge.label', __('chat.card_value.waits_for_you'))
            ->where(self::CARD.'.decision.repositories.0.repository', 'acme/tools')
            ->where(self::CARD.'.decision.decided.0.decision', RepositoryAnswer::OneChat->label()));
    }

    public function test_the_tab_of_the_chat_is_marked_until_nothing_in_it_waits_any_more(): void
    {
        $chatId = $this->chatOf($this->ada);
        $tabs = $this->app->make(ChatTabReader::class);
        $isMarked = fn (): bool => $tabs->tabsOf($this->ada, $this->openedChat($chatId))[0]->isWaiting;

        $this->requestAsAgent($chatId, 'acme/shop');

        $this->assertTrue($isMarked());

        $this->listIn($chatId, 'acme/shop');

        $this->assertFalse($isMarked());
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

    /**
     * The chat with its members, as its page reads it.
     */
    private function openedChat(string $inboxId): InboxContract
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);

        return $this->domain(InboxesApi::class)->findFirst($filters)->get();
    }
}
