<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RefreshShareScope;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Bus\Attributes\HandledBy;
use App\Sharing\Contracts\ShareScopeCommand;
use App\Sharing\Policies\SharingPolicy;
use App\Sharing\SharingCommand;
use App\Sharing\Support\ShareSummary;
use App\Support\Data\RecordIdentity;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The owner replaces a live share's linked records with those a fresh preview of its root selected, at the next
 * scope version; the token and the deadline stay the same.
 *
 * @extends SharingCommand<ShareSummary>
 */
#[HandledBy(RefreshShareScopeHandler::class)]
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
#[Authorize(SharingPolicy::class, AccessType::EditShares)]
final readonly class RefreshShareScopeCommand extends SharingCommand implements ShareScopeCommand
{
    public function __construct(
        public string $shareId,
        public string $previewId,
        public string $previewDigest,
        public string $requestKey,
    ) {}

    /**
     * @return Option<RecordIdentity>
     */
    public function namedShareRoot(): Option
    {
        return None::create();
    }

    /**
     * @return Option<string>
     */
    public function sharePreviewId(): Option
    {
        return new Some($this->previewId);
    }
}
