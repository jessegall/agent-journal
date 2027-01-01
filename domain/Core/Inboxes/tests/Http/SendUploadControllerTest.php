<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Http;

use Domain\Core\Inboxes\Http\Controllers\SendUploadController;
use Domain\Core\Inboxes\Support\UploadSendLink;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SendUploadController::class)]
final class SendUploadControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_signed_address_keeps_the_file_as_its_actor_without_a_sign_in(): void
    {
        Storage::fake('uploads');

        $actor = $this->actor();
        $inbox = $this->openInbox('Team', [$actor]);
        $values = [
            'inbox' => $inbox->id,
            'actor' => $actor->actorId(),
            'once' => 'first',
        ];
        $address = URL::temporarySignedRoute(UploadSendLink::ROUTE, now()->addMinutes(10), $values, absolute: false);

        $this->signOut();

        $this->post($address, ['file' => UploadedFile::fake()->createWithContent('notes.txt', 'Read me')])
            ->assertOk()
            ->assertSee('upload:');

        $this->assertDatabaseHas('uploads', [
            'inbox_id' => $inbox->id,
            'actor_id' => $actor->actorId(),
        ]);

        $this->withExceptionHandling();
        $this->post($address, ['file' => UploadedFile::fake()->createWithContent('more.txt', 'Again')])->assertGone();
        $this->post("/uploads/send/{$inbox->id}/{$actor->actorId()}")->assertForbidden();
    }

    public function test_an_agent_sends_only_so_many_files_a_day(): void
    {
        Storage::fake('uploads');

        $actor = $this->actor();
        $inbox = $this->openInbox('Team', [$actor]);
        $values = [
            'inbox' => $inbox->id,
            'actor' => $actor->actorId(),
            'once' => 'last',
        ];
        $address = URL::temporarySignedRoute(UploadSendLink::ROUTE, now()->addMinutes(10), $values, absolute: false);

        $this->app->make(RateLimiter::class)->increment("uploads.sent.daily.{$actor->actorId()}", 86400, 100);
        $this->withExceptionHandling();

        $this->post($address, ['file' => UploadedFile::fake()->createWithContent('notes.txt', 'Read me')])
            ->assertTooManyRequests();
    }
}
