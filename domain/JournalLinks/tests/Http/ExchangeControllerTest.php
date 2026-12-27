<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\RequestLog\Models\RequestLogEntry;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Http\Controllers\ExchangeController;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\ContractVersion;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Domain\JournalLinks\Tests\Support\SendsContractRequests;
use Illuminate\Cache\RateLimiter;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ExchangeController::class)]
final class ExchangeControllerTest extends EngineTestCase
{
    use SeedsJournalLinks;
    use SendsContractRequests;

    public function test_the_journal_with_the_key_gets_the_members_and_nothing_else(): void
    {
        config(['app.url' => 'https://journal.example']);

        $key = LinkSecret::make();
        $user = $this->actor();
        $link = $this->hostLink($user, $key);

        $this->domain(InboxesApi::class)->send($link->inbox_id->get(), 'Words that stay here for now.');

        $this->exchange($link, $key, $this->question('exchange-question'))->assertOk()->assertExactJson([
            'speaks' => [1],
            'knows' => ContractVersion::KNOWN_TYPES,
            'journal' => ['name' => 'journal.example'],
            'members' => [[
                'id' => $user->actorId(),
                'name' => 'Tester',
                'kind' => 'user',
            ]],
            'received' => 0,
            'changes' => [],
            'more' => false,
        ]);

        $this->assertSame('Journal of Grace', $link->refresh()->journal_name);
        $this->assertSame(0, RequestLogEntry::query()->count());
    }

    public function test_a_change_it_does_not_understand_is_counted_and_skipped(): void
    {
        $key = LinkSecret::make();
        $link = $this->hostLink($this->actor(), $key);
        $question = $this->question('exchange-question-from-the-future');

        $this->exchange($link, $key, $question)->assertOk()->assertJsonPath('received', 8);

        $this->exchange($link, $key, [
            ...$question,
            'changes' => [],
        ])->assertOk()->assertJsonPath('received', 8);

        $this->assertSame(8, $link->refresh()->received_number);
    }

    public function test_a_wrong_key_the_key_of_another_link_and_an_unknown_link_are_answered_alike(): void
    {
        $key = LinkSecret::make();
        $user = $this->actor();
        $link = $this->hostLink($user, $key);
        $other = $this->hostLink($user);
        $question = $this->question('exchange-question');

        $responses = [
            $this->exchange($link, LinkSecret::make(), $question),
            $this->exchange($other, $key, $question),
            $this->exchange($link, '', $question),
            $this->withToken($key)->postJson('/journal-links/01MAHFKM28G9R3SVPBA2RK6HR3/exchange', $question),
        ];

        foreach ($responses as $response) {
            $this->assertSame('{}', $response->assertUnauthorized()->getContent());
        }
    }

    public function test_a_link_that_ended_or_lost_its_chat_is_over(): void
    {
        $key = LinkSecret::make();
        $user = $this->actor();
        $ended = $this->hostLink($user, $key);
        $deleted = $this->hostLink($user, $key);

        JournalLink::query()->whereKey($ended->id)->update(['state' => JournalLinkStatus::Ended]);

        $this->dispatch(new DeleteInboxCommand($deleted->inbox_id->get()));

        foreach ([$ended, $deleted] as $link) {
            $this->exchange($link, $key, $this->question('exchange-question'))
                ->assertGone()
                ->assertExactJson(['reason' => 'ended']);
        }
    }

    public function test_a_question_that_is_not_valid_changes_nothing(): void
    {
        $key = LinkSecret::make();
        $link = $this->hostLink($this->actor(), $key);
        $question = $this->question('exchange-question');

        $change = [
            'number' => 1,
            'kind' => 'message.written',
        ];

        $this->exchange($link, $key, [
            ...$question,
            'members' => [],
        ])->assertUnprocessable();

        $this->exchange($link, $key, [
            ...$question,
            'changes' => array_fill(0, 21, $change),
        ])->assertUnprocessable();

        $this->exchange(
            $link,
            $key,
            [
                ...$question,
                'changes' => [[
                    'number' => 0,
                    'kind' => 'a',
                ]],
            ],
        )->assertUnprocessable();

        $this->exchange($link, $key, [
            ...$question,
            'speaks' => [2],
        ])
            ->assertStatus(426)
            ->assertExactJson(['speaks' => [1]]);

        $this->assertSame('Journal of Ada', $link->refresh()->journal_name);
    }

    public function test_a_question_that_is_too_large_is_not_read(): void
    {
        $key = LinkSecret::make();
        $question = $this->question('exchange-question', ['filler' => str_repeat('a', 4 * 1024 * 1024)]);

        $this->exchange($this->hostLink($this->actor(), $key), $key, $question)->assertStatus(413);
    }

    public function test_a_link_may_send_a_hundred_and_twenty_requests_a_minute(): void
    {
        $key = LinkSecret::make();
        $link = $this->hostLink($this->actor(), $key);

        $this->app->make(RateLimiter::class)->increment("journal-link:{$link->id}", 60, 120);

        $this->exchange($link, $key, $this->question('exchange-question'))->assertTooManyRequests();
    }
}
