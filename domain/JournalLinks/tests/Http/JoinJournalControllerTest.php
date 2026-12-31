<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\RequestLog\Models\RequestLogEntry;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Http\Controllers\JoinJournalController;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\JournalPair;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JoinJournalController::class)]
final class JoinJournalControllerTest extends EngineTestCase
{
    use JournalPair;
    use SeedsJournalLinks;

    public function test_a_user_who_joins_goes_to_the_new_chat(): void
    {
        $code = LinkSecret::make();

        $this->invite($this->newActor(), $code);

        $this->actor();

        $response = $this->post('/journal-links', ['link' => $this->linkOf($code)]);
        $guest = JournalLink::query()->where('role', JournalLinkRole::Guest)->sole();

        $response->assertRedirect(route('chats.show', $guest->inbox_id->get()));

        $this->assertSame(0, RequestLogEntry::query()->count());
    }

    public function test_a_refusal_shows_at_the_field(): void
    {
        $this->withExceptionHandling();

        $this->actor();

        $this->post('/journal-links', ['link' => $this->linkOf(LinkSecret::make())])
            ->assertSessionHasErrors(['link' => __('journal-links.join_refused.not_found')]);
    }

    public function test_who_is_not_signed_in_joins_nothing(): void
    {
        $this->withExceptionHandling();

        $this->post('/journal-links', ['link' => $this->linkOf(LinkSecret::make())])->assertRedirect(route('login'));

        $this->assertSame(0, JournalLink::query()->count());
    }
}
