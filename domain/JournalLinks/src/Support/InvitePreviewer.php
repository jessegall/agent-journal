<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Domain\JournalLinks\Data\Contract\PreviewRequestData;
use Domain\JournalLinks\Data\InvitePreviewData;
use Domain\JournalLinks\Data\JoinJournalData;
use Domain\JournalLinks\Dto\InviteLink;
use Domain\JournalLinks\Enums\JoinRefusal;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;

/**
 * Reads from another journal which chat its invite opens, so a user sees it before joining. Nothing is made or kept.
 */
final readonly class InvitePreviewer
{
    public function __construct(private JournalLinkClient $client) {}

    /**
     * The chat the link opens; refused when it opens none.
     */
    public function preview(JoinJournalData $data): InvitePreviewData
    {
        $invite = InviteLink::of($data->link);
        $response = $this->client->preview($invite->address(), PreviewRequestData::new($invite->code));

        if ($response instanceof JoinRefusal) {
            throw JournalLinkRefused::notJoined($response);
        }

        return InvitePreviewData::from($response);
    }
}
