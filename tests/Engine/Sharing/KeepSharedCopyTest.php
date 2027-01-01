<?php

declare(strict_types=1);

namespace Tests\Engine\Sharing;

use App\Engine\Records\Exceptions\SharedPageRefused;
use App\Engine\Records\RecordReference;
use App\Engine\Sharing\Commands\KeepSharedCopy\KeepSharedCopyCommand;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Dto\ReviewedPage;
use App\Engine\Sharing\Enums\LinkDoor;
use Domain\Documents\Models\Document;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use LogicException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepSharedCopyCommand::class)]
final class KeepSharedCopyTest extends EngineTestCase
{
    use SeedsDocuments;

    public function test_a_page_of_texts_the_record_no_longer_has_is_not_kept(): void
    {
        $this->actor();

        $document = $this->document();

        $reviewed = new ReviewedPage(
            (string) Str::ulid(),
            new RecordReference('document', $document->id),
            'fingerprint of an older text',
            new LinkAddress('https://journal.example', LinkDoor::Direct),
            str_repeat('a', 64),
            str_repeat('b', 64),
            1,
            'Title',
        );

        $this->assertThrows(fn () => $this->dispatch(new KeepSharedCopyCommand($reviewed)), SharedPageRefused::class);
        $this->assertDatabaseCount('shared_copies', 0);
    }

    public function test_nobody_without_a_session_of_their_own_keeps_a_page(): void
    {
        $this->actor();
        $document = $this->document();

        $reviewed = new ReviewedPage(
            (string) Str::ulid(),
            new RecordReference('document', $document->id),
            Document::query()->findOrFail($document->id)->sharedPage()->getOrThrow(new LogicException('No page.'))
                ->fingerprint(),
            new LinkAddress('https://journal.example', LinkDoor::Direct),
            str_repeat('a', 64),
            str_repeat('b', 64),
            1,
            'Title',
        );

        Auth::forgetGuards();

        $this->assertThrows(fn () => $this->dispatch(new KeepSharedCopyCommand($reviewed)), SharedPageRefused::class);
        $this->assertDatabaseCount('shared_copies', 0);
    }
}
