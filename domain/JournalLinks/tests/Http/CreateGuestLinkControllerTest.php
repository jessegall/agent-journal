<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use Domain\JournalLinks\Http\Controllers\CreateGuestLinkController;
use Domain\JournalLinks\Tests\Support\SeedsGuestChats;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateGuestLinkController::class)]
final class CreateGuestLinkControllerTest extends EngineTestCase
{
    use SeedsGuestChats;

    public function test_it_answers_with_the_receipt_and_offers_reading_alone(): void
    {
        config(['app.url' => 'https://journal.example']);
        $this->startGuestChat();
        $this->actingAs($this->host);
        $choices = [
            'role' => 'read',
            'minutes' => 60,
            'earlier' => false,
            'secretDigest' => hash('sha256', 'invite'),
            'operationId' => '0b6c6a0e-3f1d-4f7a-9d55-2f6f4f1a9b10',
        ];

        $this->assertThrows(
            fn () => $this->post(route('guest-links.store', $this->inboxId), [...$choices, 'role' => 'write']),
            ValidationException::class,
        );
        $this->post(route('guest-links.store', $this->inboxId), $choices)->assertRedirect();

        $this->assertDatabaseHas('journal_guest_links', ['inbox_id' => $this->inboxId, 'minutes' => 60]);
    }
}
