<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Data\SharedLinkReceiptData;
use App\Engine\Records\RecordReference;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Sharing\Commands\IssueSharedLink\IssueSharedLinkCommand;
use App\Engine\Sharing\Dto\SharedLinkIssue;
use App\Engine\Sharing\Enums\ShareLifetime;
use App\Engine\Sharing\PublicLinks;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A journal with public links on, and pages of documents reviewed and issued as the dialog does.
 */
trait ReviewsSharedPages
{
    use SeedsSharedLinks;

    private const string PUBLIC_ORIGIN = 'https://journal.example.com';

    private const string FIRST_KEY = 'k1k1k1k1k1k1k1k1k1k1k1k1k1k1k1k1k1k1k1k1k1k';

    private FakeSecretStorage $secrets;

    /**
     * Turns public links on at an address that is leased.
     */
    private function sharePublicly(): void
    {
        config(['app.url' => self::PUBLIC_ORIGIN]);
        Storage::fake('shared-copies');
        $this->secrets = $this->fakeSecrets();
        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, true));
        $this->leaseShared(self::PUBLIC_ORIGIN);
    }

    /**
     * The page of the document as the person now reviews it.
     *
     * @return array{copyId: string, manifest: string}
     */
    private function reviewed(string $documentId): array
    {
        $asked = ['type' => 'document', 'id' => $documentId];

        return $this->post(route('records.share.preview'), $asked, ['Sec-Fetch-Site' => 'same-origin'])
            ->assertOk()->json();
    }

    /**
     * A press for a link to the reviewed page.
     *
     * @param  array{copyId: string, manifest: string}  $reviewed
     * @param  Option<string>  $password  the digest of what the password gives
     */
    private function press(
        array $reviewed,
        int $generation = 0,
        string $key = self::FIRST_KEY,
        ShareLifetime $lifetime = ShareLifetime::Week,
        string|null $operationId = null,
        Option $password = new None(),
    ): SharedLinkIssue {
        return new SharedLinkIssue(
            $reviewed['copyId'],
            $reviewed['manifest'],
            hash('sha256', $key),
            $key,
            $lifetime,
            $generation,
            $operationId ?? (string) Str::uuid(),
            $password,
        );
    }

    /**
     * Presses for the link of the document.
     */
    private function issue(string $documentId, SharedLinkIssue $press): SharedLinkReceiptData
    {
        return $this->dispatch(new IssueSharedLinkCommand(new RecordReference('document', $documentId), $press));
    }
}
