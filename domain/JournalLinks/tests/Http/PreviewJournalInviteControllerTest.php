<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use Domain\JournalLinks\Http\Controllers\PreviewJournalInviteController;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PreviewJournalInviteController::class)]
final class PreviewJournalInviteControllerTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_a_code_shows_the_chat_of_its_invite_and_an_unknown_one_nothing(): void
    {
        $code = LinkSecret::make();
        $invite = $this->invite($this->actor(), $code);

        $this->postJson('/journal-invites/preview', ['code' => $code])
            ->assertOk()
            ->assertJsonPath('label', $invite->label);

        $this->withExceptionHandling()
            ->postJson('/journal-invites/preview', ['code' => LinkSecret::make()])
            ->assertClientError();
    }
}
