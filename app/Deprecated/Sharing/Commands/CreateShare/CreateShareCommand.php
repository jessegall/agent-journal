<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\CreateShare;

use App\Deprecated\Bus\Attributes\Commands\RequiresRequestKey;
use App\Deprecated\Sharing\Contracts\ShareScopeCommand;
use App\Deprecated\Sharing\SharingCommand;
use App\Deprecated\Sharing\Support\ShareSummary;
use App\Deprecated\Support\Data\RecordIdentity;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The owner shares a root with the linked records a fresh preview showed, for a number of minutes; the request fills
 * in seven days when the owner names none. It runs once per request key, and answers with the share's id, number and
 * state, never its token.
 *
 * @extends SharingCommand<ShareSummary>
 *
 * @deprecated
 */
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class CreateShareCommand extends SharingCommand implements ShareScopeCommand
{
    public function __construct(
        public string $previewId,
        public string $previewDigest,
        public int $minutesUntilExpiry,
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
