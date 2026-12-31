<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\RequestLog\Models\RequestLogEntry;
use App\Http\Middleware\InertiaMiddleware;
use Domain\JournalLinks\Http\Controllers\CreateJournalInviteController;
use Domain\JournalLinks\Models\JournalInvite;
use Inertia\Support\SessionKey;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateJournalInviteController::class)]
final class CreateJournalInviteControllerTest extends EngineTestCase
{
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

    public function test_the_page_that_shows_the_link_leaves_no_code_in_the_request_log(): void
    {
        config(['app.url' => 'https://journal.example']);

        $this->actingOwner();

        $this->from(route('settings.tunnels'))->post('/journal-invites', ['label' => 'Website'])->assertRedirect();

        $shown = $this->get(route('settings.tunnels'), [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) app(InertiaMiddleware::class)->version(request()),
        ]);
        $code = basename((string) $shown->json('flash.'.CreateJournalInviteController::MADE.'.link'));

        $this->assertTrue(JournalInvite::query()->withCode($code)->exists());

        $logged = RequestLogEntry::query()->get();

        $this->assertNotCount(0, $logged);
        $this->assertStringNotContainsString($code, $logged->toJson());
    }

    public function test_who_is_not_signed_in_makes_none(): void
    {
        $this->withExceptionHandling();

        config(['app.url' => 'https://journal.example']);

        $this->post('/journal-invites', ['label' => 'Website'])->assertRedirect(route('login'));

        $this->assertSame(0, JournalInvite::query()->count());
    }
}
