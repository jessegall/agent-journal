<?php

declare(strict_types=1);

namespace App\Sharing\Resources;

use App\Sharing\Models\ShareMember;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One linked record a share's current scope approves, with the link it was reached by.
 */
#[TypeScript]
final class ShareMemberData extends Resource
{
    public function __construct(
        public readonly string $targetType,
        #[Ulid]
        public readonly string $targetId,
        #[Ulid]
        public readonly string $linkId,
    ) {}

    public static function fromMember(ShareMember $member): self
    {
        return new self($member->target_type, $member->target_id, $member->link_id);
    }
}
