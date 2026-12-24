<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\Options\None;
use Domain\JournalLinks\Http\Controllers\PreviewJournalController;
use Domain\JournalLinks\Http\Controllers\PreviewJournalInviteController;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\JournalPair;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Inertia\Support\SessionKey;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(PreviewJournalController::class)]
#[Tests(PreviewJournalInviteController::class)]
final class JournalPreviewControllersTest extends EngineTestCase
{
    use JournalPair;
    use SeedsJournalLinks;

    public function test_a_pasted_link_shows_which_chat_it_opens_and_uses_nothing_up(): void
    {
        $this->actor();

        $code = LinkSecret::make();
        $invite = $this->invite($this->newActor(), $code);

        $this->post('/journal-links/preview', ['link' => $this->linkOf($code)])->assertRedirect();

        $shown = session(SessionKey::FLASH_DATA)[PreviewJournalController::READ];

        $this->assertSame('Website', $shown['label']);
        $this->assertSame($invite->expires_at->toIso8601String(), $shown['until']);
        $this->assertNotSame('', $shown['journal']);
        $this->assertEquals(None::create(), $invite->refresh()->refusal());
        $this->assertSame(0, JournalLink::query()->count());
    }

    public function test_a_link_that_opens_nothing_says_why_under_the_field(): void
    {
        $this->actor();

        $code = LinkSecret::make();

        $invite = $this->invite($this->newActor(), $code);

        $this->seedAsCommand(static fn () => $invite->cancel());

        $this->withExceptionHandling();

        $this->post('/journal-links/preview', ['link' => $this->linkOf($code)])->assertSessionHasErrors([
            'link' => 'Withdrawn',
        ]);

        $this->post('/journal-links/preview', ['link' => 'https://host.example'])->assertSessionHasErrors([
            'link' => 'Not an invite link',
        ]);

        $this->post('/journal-links/preview', ['link' => $this->linkOf(LinkSecret::make())])->assertSessionHasErrors([
            'link' => 'Not found',
        ]);
    }
}
