<?php

declare(strict_types=1);

namespace App\Sharing\Resources;

use App\Sharing\Concerns\OptionalOrMissing;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Models\Share;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share or an open proposal of the record on its preview page, which a confirmed preview refreshes or approves.
 */
#[TypeScript]
final class RootShareData extends Resource
{
    use OptionalOrMissing;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly ShareStatus $status,
    ) {}

    public static function fromShare(Share $share): self
    {
        return new self($share->id, $share->number, $share->status);
    }
}
