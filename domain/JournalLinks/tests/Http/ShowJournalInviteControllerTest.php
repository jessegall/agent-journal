<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\Options\None;
use App\Engine\RequestLog\Models\RequestLogEntry;
use Domain\JournalLinks\Http\Controllers\ShowJournalInviteController;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowJournalInviteController::class)]
final class ShowJournalInviteControllerTest extends EngineTestCase
{
    use SeedsJournalLinks;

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
}
