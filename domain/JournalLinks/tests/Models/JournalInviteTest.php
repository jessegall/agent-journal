<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Models;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\JournalLinks\Enums\InviteRefusal;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(JournalInvite::class)]
final class JournalInviteTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_only_the_digest_of_the_code_is_stored_and_finds_the_invite(): void
    {
        $code = LinkSecret::make();
        $invite = $this->invite($this->actor(), $code);

        $row = json_encode(DB::table('journal_invites')->sole(), JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString($code, $row);
        $this->assertTrue($invite->is(JournalInvite::query()->withCode($code)->sole()));
        $this->assertFalse(JournalInvite::query()->withCode(LinkSecret::make())->exists());
    }

    public function test_an_invite_works_until_it_expires(): void
    {
        $invite = $this->invite($this->actor(), expiresAt: now()->addHour());

        $this->assertEquals(None::create(), $invite->refusal());

        $this->travel(61)->minutes();

        $this->assertEquals(new Some(InviteRefusal::Expired), $invite->refusal());
        $this->assertThrows($invite->withdraw(...), JournalLinkRefused::class);
    }

    public function test_an_invite_is_used_once(): void
    {
        $user = $this->actor();
        $invite = $this->invite($user);

        $link = $this->hostLink($user);

        $this->seedAsCommand(static fn () => $invite->useFor($link));

        $this->assertEquals(new Some(InviteRefusal::Used), $invite->refresh()->refusal());
        $this->assertThrows(fn () => $invite->useFor($this->hostLink($user)), JournalLinkRefused::class);
    }

    public function test_a_withdrawn_invite_opens_nothing(): void
    {
        $user = $this->actor();
        $invite = $this->invite($user);

        $this->seedAsCommand($invite->withdraw(...));

        $this->assertEquals(new Some(InviteRefusal::Withdrawn), $invite->refresh()->refusal());
        $this->assertThrows(fn () => $invite->useFor($this->hostLink($user)), JournalLinkRefused::class);
    }

    public function test_an_actor_has_ten_invites_open_at_most(): void
    {
        $user = $this->actor();

        foreach (range(1, 10) as $number) {
            $invite = $this->invite($user);
        }

        $this->assertThrows(fn () => $this->invite($user), JournalLinkRefused::class);

        $this->invite($this->newActor());
        $this->seedAsCommand($invite->withdraw(...));
        $this->invite($user);

        $this->assertSame(10, JournalInvite::query()->forActor($user)->open()->count());
    }
}
