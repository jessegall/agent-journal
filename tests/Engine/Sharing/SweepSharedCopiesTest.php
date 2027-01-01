<?php

declare(strict_types=1);

namespace Tests\Engine\Sharing;

use App\Engine\Records\Models\SharedCopy;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Sharing\Jobs\SweepSharedCopies;
use App\Engine\Sharing\PublicLinks;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SweepSharedCopies::class)]
final class SweepSharedCopiesTest extends EngineTestCase
{
    use SeedsDocuments;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://journal.example.com']);

        Storage::fake(SharedCopy::DISK);

        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, true));
    }

    public function test_a_young_folder_and_a_kept_review_stay_and_an_old_folder_nothing_names_goes(): void
    {
        $this->actor();
        $kept = $this->preview();
        $this->folderAged('orphan', 3600);
        $this->folderAged('young', 5);
        $this->age($kept, 3600);

        dispatch_sync(new SweepSharedCopies());

        Storage::disk(SharedCopy::DISK)->assertExists(["{$kept}/1", 'young/1']);
        Storage::disk(SharedCopy::DISK)->assertMissing('orphan/1');
    }

    public function test_a_review_nobody_approved_in_a_day_goes_with_its_page(): void
    {
        $this->actor();
        $kept = $this->preview();

        $this->travel(2)->days();

        dispatch_sync(new SweepSharedCopies());

        $this->assertDatabaseCount('shared_copies', 0);
        Storage::disk(SharedCopy::DISK)->assertMissing("{$kept}/1");
    }

    /**
     * The id of the review made of a new document.
     */
    private function preview(): string
    {
        $asked = [
            'type' => 'document',
            'id' => $this->document()->id,
        ];

        return (string) $this->post(route('records.share.preview'), $asked, ['Sec-Fetch-Site' => 'same-origin'])
            ->assertOk()->json('copyId');
    }

    /**
     * A folder with a page, last written so many seconds ago.
     */
    private function folderAged(string $folder, int $seconds): void
    {
        Storage::disk(SharedCopy::DISK)->put("{$folder}/1", 'page');

        $this->age($folder, $seconds);
    }

    /**
     * Has the folder last written so many seconds ago.
     */
    private function age(string $folder, int $seconds): void
    {
        touch(Storage::disk(SharedCopy::DISK)->path($folder), now()->getTimestamp() - $seconds);
    }
}
