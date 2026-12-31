<?php

declare(strict_types=1);

namespace Domain\Screenshots\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Screenshots\Data\BrowserInstallCardData;
use Domain\Screenshots\Events\BrowserInstallEvent;
use Domain\Screenshots\Models\BrowserInstall;

/**
 * The card of the browser a chat asked for.
 */
#[ReloadSignal(BrowserInstallEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[CardOf(BrowserInstall::class, BrowserInstallCardData::class, showsOnlyWhereMarked: true)]
final readonly class BrowserInstallCard extends RecordCard {}
