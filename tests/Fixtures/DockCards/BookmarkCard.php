<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use Domain\Chat\Attributes\CardOf;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;

/**
 * The card of a bookmark: a domain's own card, which the chat draws without knowing the domain.
 */
#[ReloadSignal(BookmarkEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[CardOf(Bookmark::class, BookmarkCardData::class)]
final readonly class BookmarkCard extends RecordCard {}
