<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Data;

use App\Deprecated\Sharing\Models\ShareMember;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One linked record a share's current scope approves, with the link it was reached by.
 *
 * @deprecated
 */
#[TypeScript]
final class ShareMemberData extends Data
{
    public function __construct(
        public readonly string $targetType,
        #[Ulid]
        public readonly string $targetId,
        #[Ulid]
        public readonly string $linkId,
    ) {}

    /**
     * The member as its Resource gives it, with the link it was reached by.
     */
    public static function fromShareMember(ShareMember $member): self
    {
        $resource = $member->asResource();

        return self::from([
            'targetType' => $resource->targetType,
            'targetId' => $resource->targetId,
            'linkId' => $member->link_id,
        ]);
    }
}
