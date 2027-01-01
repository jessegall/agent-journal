<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A comment a visitor of the link wrote, as the comments of its artifact show it.
 */
#[TypeScript]
final class VisitorCommentData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name  what the visitor calls themself
     * @param  string  $body
     * @param  int  $version  the version that was shown
     * @param  string  $sentAt
     * @param  Option<PageActionData>  $send  none once it went to the agent, or for who may not write to it
     * @param  bool  $isSent  whether it went to the agent
     * @param  PageActionData  $remove
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $body,
        public readonly int $version,
        public readonly string $sentAt,
        public readonly Option $send,
        public readonly bool $isSent,
        public readonly PageActionData $remove,
    ) {}
}
