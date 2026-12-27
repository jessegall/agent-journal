<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Data\JoinJournalData;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\RemoteMember;
use Domain\JournalLinks\Resources\JournalLinkResource;
use Domain\JournalLinks\Support\JournalJoiner;
use Domain\JournalLinks\Support\LinkSecret;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalJoiner::class)]
final class JournalJoinerTest extends EngineTestCase
{
    use JournalPair;
    use SeedsJournalLinks;

    public function test_joining_opens_one_chat_on_each_side_with_who_is_on_the_other(): void
    {
        $this->actor();

        $code = LinkSecret::make();

        $this->invite($this->newActor(), $code);

        $link = $this->join($this->linkOf($code));
        $guest = JournalLink::query()->findOrFail($link->id);
        $host = JournalLink::query()->where('role', JournalLinkRole::Host)->sole();

        $this->assertSame($host->id, $guest->host_link_id->get());
        $this->assertSame([JournalLinkStatus::Active, JournalLinkStatus::Active], [$guest->state, $host->state]);
        $this->assertSame(self::HOST, $guest->address->get());
        $this->assertSame('Website', $this->domain(InboxesApi::class)->findOrFailById($guest->inbox_id->get())->label);
        $this->assertSame([$host->actor_id], $guest->members()->pluck('remote_id')->all());
        $this->assertSame([$guest->actor_id], $host->members()->pluck('remote_id')->all());
    }

    public function test_a_lost_response_is_requested_again_with_the_same_key(): void
    {
        $this->actor();

        $code = LinkSecret::make();

        $this->invite($this->newActor(), $code);

        $this->lost = 1;

        $this->assertRefused('journal_link.not_reached', $this->linkOf($code));

        $first = $this->join($this->linkOf($code));

        $this->assertSame($first->id, $this->join($this->linkOf($code))->id);
        $this->assertSame(2, JournalLink::query()->count());
        $this->assertSame(1, $this->app->make(SecretStorage::class)->count());
    }

    public function test_a_journal_that_is_not_reached_opens_no_chat(): void
    {
        $this->actor();

        $code = LinkSecret::make();

        $this->invite($this->newActor(), $code);

        $this->broken = 1;

        $this->assertRefused('journal_link.not_reached', $this->linkOf($code));

        $this->assertSame([JournalLinkStatus::Joining], JournalLink::query()->pluck('state')->all());
        $this->assertSame(0, RemoteMember::queryUnder(JournalLink::query())->count());
    }

    public function test_a_refusal_is_told_and_leaves_no_link_and_no_key(): void
    {
        $this->actor();

        [$cancelled, $expired, $used] = [LinkSecret::make(), LinkSecret::make(), LinkSecret::make()];

        $host = $this->newActor();

        $this->seedAsCommand($this->invite($host, $cancelled)->cancel(...));

        $this->invite($host, $expired, now()->subMinute());

        $usedInvite = $this->invite($host, $used);
        $link = $this->hostLink($host);

        $this->seedAsCommand(static fn () => $usedInvite->assignJournalLink($link));

        $this->assertRefused('journal_link.withdrawn', $this->linkOf($cancelled));
        $this->assertRefused('journal_link.expired', $this->linkOf($expired));
        $this->assertRefused('journal_link.used', $this->linkOf($used));
        $this->assertRefused('journal_link.not_found', $this->linkOf(LinkSecret::make()));

        $this->assertSame(0, JournalLink::query()->where('role', JournalLinkRole::Guest)->count());
        $this->assertSame(0, $this->app->make(SecretStorage::class)->count());
    }

    #[TestWith([503, 'not_reached'])]
    #[TestWith([302, 'not_reached'])]
    #[TestWith([200, 'not_reached'])]
    #[TestWith([422, 'not_accepted'])]
    #[TestWith([413, 'not_accepted'])]
    #[TestWith([426, 'newer_version'])]
    public function test_every_other_answer_has_its_words(int $status, string $why): void
    {
        $this->actor();

        $this->fixedResponse = Http::response(['link' => '../etc'], $status);

        $this->assertRefused("journal_link.{$why}", $this->linkOf(LinkSecret::make()));
    }

    public function test_an_address_inside_the_own_network_gets_no_request(): void
    {
        $this->actor();

        $this->assertRefused('journal_link.not_public', $this->linkOf(LinkSecret::make(), 'https://inside.example'));
        $this->assertRefused('journal_link.not_public', $this->linkOf(LinkSecret::make(), 'https://127.0.0.1'));
        $this->assertRefused('journal_link.not_public', $this->linkOf(LinkSecret::make(), 'https://host.example:8443'));

        Http::assertNothingSent();

        $this->assertSame(0, JournalLink::query()->count());
    }

    #[TestWith(['https://host.example/elsewhere/%s'])]
    #[TestWith(['http://host.example/journal-invites/%s'])]
    #[TestWith(['https://host.example/journal-invites/short'])]
    #[TestWith(['https://user@host.example/journal-invites/%s'])]
    #[TestWith(['https://host.example/journal-invites/%s?next=1'])]
    public function test_a_text_that_is_no_invite_link_is_refused(string $text): void
    {
        $this->actor();

        $this->assertRefused('journal_link.no_invite', sprintf($text, LinkSecret::make()));

        Http::assertNothingSent();
    }

    /**
     * Joins as the signed-in user.
     */
    private function join(string $link): JournalLinkResource
    {
        return $this->app->make(JournalJoiner::class)->join(JoinJournalData::new($link));
    }

    /**
     * Joining with the link is refused for the reason.
     */
    private function assertRefused(string $refusal, string $link): void
    {
        try {
            $this->join($link);
        } catch (JournalLinkRefused $refused) {
            $this->assertSame($refusal, $refused->refusal);

            return;
        }

        $this->fail("Joining was not refused with {$refusal}.");
    }
}
