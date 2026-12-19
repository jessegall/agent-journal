<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use Override;
use App\Engine\Records\RecordReference;
use Domain\Chat\Concerns\DocksNewRecord;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;

/**
 * Offers a new bookmark to the dock of the chat its agent works in; left out while Chat is off.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockCreatedBookmark implements Job
{
    use DocksNewRecord;

    public function __construct(public string $bookmarkId) {}

    /**
     * The new bookmark.
     */
    #[Override]
    protected function record(): RecordReference
    {
        return RecordReference::to(Bookmark::class, $this->bookmarkId);
    }
}
