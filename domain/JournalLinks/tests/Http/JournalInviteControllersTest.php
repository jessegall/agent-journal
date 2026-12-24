<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\RequestLog\Models\RequestLogEntry;
use App\Models\User;
use Domain\JournalLinks\Enums\InviteRefusal;
use Domain\JournalLinks\Http\Controllers\CreateJournalInviteController;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Inertia\Support\SessionKey;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(CreateJournalInviteController::class)]
final class JournalInviteControllersTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_a_signed_in_user_makes_an_invite_and_gets_its_link_once(): void
    {
        config(['app.url' => 'https://journal.example']);

        $this->actor();

        $this->post('/journal-invites', ['label' => 'Website'])->assertRedirect();

        $made = session(SessionKey::FLASH_DATA)[CreateJournalInviteController::MADE];

        $this->assertSame('Website', $made['label']);
        $this->assertTrue(JournalInvite::query()->withCode(basename($made['link']))->exists());
        $this->assertSame(0, RequestLogEntry::query()->count());
    }

    public function test_who_is_not_signed_in_makes_none(): void
    {
        $this->withExceptionHandling();

        config(['app.url' => 'https://journal.example']);

        $this->post('/journal-invites', ['label' => 'Website'])->assertRedirect(route('login'));

        $this->assertSame(0, JournalInvite::query()->count());
    }

    public function test_opening_the_link_uses_nothing_up_and_says_the_same_for_every_code(): void
    {
        $code = LinkSecret::make();
        $invite = $this->invite($this->newActor(), $code);

        $known = $this->get("/journal-invites/{$code}")->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
        $unknown = $this->get('/journal-invites/'.LinkSecret::make())->assertOk();

        $this->assertSame($unknown->getContent(), $known->getContent());
        $this->assertStringNotContainsString($invite->label, (string) $known->getContent());
        $this->assertEquals(None::create(), $invite->refresh()->refusal());
        $this->assertSame([], $known->headers->getCookies());
        $this->assertSame(0, RequestLogEntry::query()->count());
    }

    public function test_only_who_made_an_invite_or_an_owner_cancels_it(): void
    {
        $this->withExceptionHandling();

        $invite = $this->invite($this->newActor());
        $user = $this->actor();

        $this->post("/journal-invites/{$invite->id}/withdraw")->assertNotFound();

        $this->assertEquals(None::create(), $invite->refresh()->refusal());

        User::query()->whereKey($user->actorId())->update(['is_owner' => true]);

        $this->post("/journal-invites/{$invite->id}/withdraw")->assertRedirect();

        $this->assertEquals(new Some(InviteRefusal::Cancelled), $invite->refresh()->refusal());
    }
}
