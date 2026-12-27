<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\Actors\Contracts\UserReader;
use App\Engine\RequestLog\Models\RequestLogEntry;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\JournalLinks\Enums\RemoteMemberType;
use Domain\JournalLinks\Http\Controllers\AcceptJournalInviteController;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\RemoteMember;
use Domain\JournalLinks\Support\ContractVersion;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Domain\JournalLinks\Tests\Support\SendsContractRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(AcceptJournalInviteController::class)]
final class AcceptJournalInviteControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsJournalLinks;
    use SendsContractRequests;

    public function test_a_journal_that_joins_gets_one_new_chat_with_who_invited_it(): void
    {
        config(['app.url' => 'https://journal.example']);

        [$code, $key] = [LinkSecret::make(), LinkSecret::make()];

        $user = $this->actor();

        $this->invite($user, $code);

        $response = $this->accept($this->question('accept-question', [
            'code' => $code,
            'key' => $key,
        ]));

        $link = JournalLink::query()->sole();

        $response->assertCreated()->assertExactJson([
            'speaks' => [1],
            'knows' => ContractVersion::KNOWN_TYPES,
            'link' => $link->id,
            'label' => 'Website',
            'journal' => ['name' => 'journal.example'],
            'members' => [[
                'id' => $user->actorId(),
                'name' => 'Tester',
                'kind' => 'user',
            ]],
        ]);

        $members = $link->members()->get();
        $filters = InboxFilters::all()->withMembers()->only($link->inbox_id->get());
        $inbox = $this->domain(InboxesApi::class)->findMany($filters)->sole();

        $this->assertSame('Journal of Grace', $link->journal_name);
        $this->assertSame(['message.written', 'message.deleted', 'link.ended'], $link->known_types);
        $this->assertSame([$user->actorId()], $inbox->ownerActorId->map(static fn (string $id): array => [$id])->get());

        $this->assertEqualsCanonicalizing(
            [$user->actorId(), ...$members->pluck('actor_id')],
            $inbox->memberActorIds(),
        );

        $this->assertSame([], $this->app->make(UserReader::class)->among($members->pluck('actor_id')->all()));
    }

    public function test_neither_the_code_nor_the_key_is_kept_or_logged(): void
    {
        [$code, $key] = [LinkSecret::make(), LinkSecret::make()];

        $this->invite($this->actor(), $code);

        $this->accept($this->question('accept-question', [
            'code' => $code,
            'key' => $key,
        ]))->assertCreated();

        $storeds = json_encode(
            [DB::table('journal_invites')->get(), DB::table('journal_links')->get()],
            JSON_THROW_ON_ERROR,
        );

        $this->assertStringNotContainsString($code, $storeds);
        $this->assertStringNotContainsString($key, $storeds);
        $this->assertSame(0, RequestLogEntry::query()->count());
    }

    public function test_the_same_key_gets_the_same_answer_again_and_another_key_none(): void
    {
        $code = LinkSecret::make();

        $question = $this->question('accept-question', [
            'code' => $code,
            'key' => LinkSecret::make(),
        ]);

        $this->invite($this->actor(), $code);

        $first = $this->accept($question)->assertCreated();

        $this->assertSame($first->json(), $this->accept($question)->assertCreated()->json());

        $this->accept([
            ...$question,
            'key' => LinkSecret::make(),
        ])->assertGone()->assertExactJson(['reason' => 'used']);

        $this->assertSame(1, JournalLink::query()->count());
    }

    public function test_an_invite_that_is_over_says_why(): void
    {
        [$cancelled, $expired] = [LinkSecret::make(), LinkSecret::make()];

        $user = $this->actor();

        $this->seedAsCommand($this->invite($user, $cancelled)->cancel(...));

        $this->invite($user, $expired, now()->subMinute());

        $question = $this->question('accept-question', ['key' => LinkSecret::make()]);

        $this->accept([
            ...$question,
            'code' => $cancelled,
        ])->assertGone()->assertExactJson(['reason' => 'withdrawn']);

        $this->accept([
            ...$question,
            'code' => $expired,
        ])->assertGone()->assertExactJson(['reason' => 'expired']);

        $this->accept([
            ...$question,
            'code' => LinkSecret::make(),
        ])->assertNotFound();

        $this->assertSame(0, JournalLink::query()->count());
    }

    public function test_a_question_from_the_future_is_understood_as_far_as_it_goes(): void
    {
        $code = LinkSecret::make();

        $this->invite($this->actor(), $code);

        $this->accept(
            $this->question('accept-question-from-the-future', [
                'code' => $code,
                'key' => LinkSecret::make(),
            ]),
        )
            ->assertCreated();

        $link = JournalLink::query()->sole();

        $this->assertSame(['message.written', 'screen.shared'], $link->known_types);
        $this->assertSame([RemoteMemberType::User], $link->members()->pluck('type')->all());
    }

    public function test_a_journal_without_a_version_in_common_is_told_which_there_are(): void
    {
        $question = $this->question('accept-question', ['speaks' => [2, 3]]);

        $this->accept($question)->assertStatus(426)->assertExactJson(['speaks' => [1]]);
    }

    #[TestWith([['code' => null]])]
    #[TestWith([['members' => []]])]
    #[TestWith([['key' => 'short']])]
    #[TestWith([['members' => 'Ada']])]
    #[TestWith([['journal' => 'Ada']])]
    #[TestWith([['members' => [[
        'id' => '../etc',
        'name' => 'Ada',
    ]]]])]
    public function test_a_question_that_is_not_valid_opens_nothing(array $values): void
    {
        $code = LinkSecret::make();

        $this->invite($this->actor(), $code);

        $question = $this->question('accept-question', [
            'code' => $code,
            'key' => LinkSecret::make(),
            ...$values,
        ]);

        $this->accept($question)->assertUnprocessable();

        $this->assertSame(0, JournalLink::query()->count());
    }

    public function test_a_journal_joins_with_twenty_members_at_most(): void
    {
        $code = LinkSecret::make();

        $question = $this->question('accept-question', [
            'code' => $code,
            'key' => LinkSecret::make(),
        ]);

        $members = array_map(
            static fn (int $number): array => [
                'id' => (string) Str::ulid(),
                'name' => "Member {$number}",
            ],
            range(1, 21),
        );

        $this->invite($this->actor(), $code);

        $this->accept([
            ...$question,
            'members' => $members,
        ])->assertUnprocessable();
    }

    public function test_a_question_that_is_too_large_is_not_read(): void
    {
        $this->accept($this->question('accept-question', ['filler' => str_repeat('a', 65 * 1024)]))->assertStatus(413);
    }

    public function test_an_address_tries_ten_codes_a_minute(): void
    {
        $this->app->make('cache')->store()->clear();

        foreach (range(1, 10) as $try) {
            $this->accept([])->assertUnprocessable();
        }

        $this->accept([])->assertTooManyRequests();
    }

    public function test_an_invite_of_an_agent_opens_a_chat_for_the_user_it_works_for(): void
    {
        $code = LinkSecret::make();
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->invite($agent, $code);

        $question = $this->question('accept-question', [
            'code' => $code,
            'key' => LinkSecret::make(),
        ]);

        $this->accept($question)
            ->assertCreated()
            ->assertJsonCount(2, 'members')
            ->assertJsonPath('members.1.kind', 'agent');

        $inbox = $this->domain(InboxesApi::class)->findOrFailById(JournalLink::query()->sole()->inbox_id->get());

        $this->assertSame($user->actorId(), $inbox->ownerActorId->get());
    }

    #[WritesRecords('an agent of an older version, from before each had a user')]
    public function test_an_invite_of_who_is_gone_opens_nothing(): void
    {
        $code = LinkSecret::make();
        $agent = $this->agentActor();

        Agent::query()->where('actor_id', $agent->actorId())->update(['owner_actor_id' => null]);

        $this->invite($agent, $code);

        $question = $this->question('accept-question', [
            'code' => $code,
            'key' => LinkSecret::make(),
        ]);

        $this->accept($question)->assertGone()->assertExactJson(['reason' => 'withdrawn']);
    }

    #[WritesRecords('more shared chats than a test has time to make one by one')]
    public function test_a_journal_that_shares_as_many_chats_as_it_may_is_busy(): void
    {
        $code = LinkSecret::make();
        $user = $this->actor();
        $stored = DB::table('journal_links')->where('id', $this->hostLink($user)->id)->first();

        foreach (range(2, JournalLink::LIMIT) as $number) {
            $inbox = $this->domain(InboxesApi::class)->createFor($user, "Chat {$number}", $user);

            DB::table('journal_links')->insert(
                [
                    ...(array) $stored,
                    'id' => (string) Str::ulid(),
                    'inbox_id' => $inbox->id,
                ],
            );
        }

        $this->invite($user, $code);

        $question = $this->question('accept-question', [
            'code' => $code,
            'key' => LinkSecret::make(),
        ]);

        $this->accept($question)->assertServiceUnavailable();

        $this->assertSame(0, RemoteMember::queryUnder(JournalLink::query())->count());
    }
}
