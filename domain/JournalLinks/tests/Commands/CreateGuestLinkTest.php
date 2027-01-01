<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\JournalLinks\Commands\CreateGuestLink\CreateGuestLinkCommand;
use Domain\JournalLinks\Data\GuestLinkReceiptData;
use Domain\JournalLinks\Dto\GuestRequested;
use Domain\JournalLinks\Exceptions\GuestLinkRefused;
use Domain\JournalLinks\Models\GuestLink;
use Domain\JournalLinks\Tests\Support\SeedsGuestChats;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateGuestLinkCommand::class)]
final class CreateGuestLinkTest extends EngineTestCase
{
    use SeedsGuestChats;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://journal.example']);
    }

    public function test_the_same_request_gives_the_same_link_and_a_replacement_ends_the_old_one(): void
    {
        $this->startGuestChat();
        $this->current()->actAs($this->host);
        $operation = (string) Str::uuid();

        $first = $this->create($operation);
        $again = $this->create($operation);
        $old = DB::table('journal_guest_links')->sole()->id;
        $this->create((string) Str::uuid(), $old);

        $this->assertSame($first->handle, $again->handle);
        $this->assertSame([true, false], DB::table('journal_guest_links')->orderBy('created_at')->pluck('ended_at')
            ->map(static fn (string|null $at): bool => $at !== null)->all());
    }

    public function test_a_sixth_link_of_a_chat_and_an_agent_are_refused(): void
    {
        $this->startGuestChat();
        $this->current()->actAs($this->host);

        foreach (range(1, 5) as $ignored) {
            $this->create((string) Str::uuid());
        }

        $this->assertThrows(fn () => $this->create((string) Str::uuid()), GuestLinkRefused::class);

        $this->current()->actAs($this->agent);
        $this->assertThrows(fn () => $this->create((string) Str::uuid()), GuestLinkRefused::class);
    }

    public function test_a_member_who_only_reads_the_chat_can_neither_make_nor_end_a_link(): void
    {
        $this->startGuestChat();
        $this->current()->actAs($this->host);
        $this->create((string) Str::uuid());
        $link = GuestLink::query()->sole();
        $reader = $this->newActor();
        $this->domain(InboxesApi::class)->addMember($this->inboxId, $reader->actorId(), InboxAccess::Read);

        $this->assertFalse(Gate::forUser($reader)->allows('delete', $link));
        $this->current()->actAs($reader);
        $this->assertThrows(fn () => $this->create((string) Str::uuid()), GuestLinkRefused::class);
    }

    private function create(string $operationId, string $replaces = ''): GuestLinkReceiptData
    {
        $old = $replaces === '' ? new None() : new Some($replaces);
        $requested = new GuestRequested(60, false, hash('sha256', 'invite'), $operationId, $old);

        return $this->dispatch(new CreateGuestLinkCommand($this->inboxId, $requested));
    }
}
