<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Data;

use App\Deprecated\Sharing\Concerns\OptionalOrMissing;
use App\Deprecated\Sharing\Enums\ShareStatus;
use App\Deprecated\Sharing\Models\Share;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share or an open proposal of the record on its preview page, which a confirmed preview refreshes or approves.
 *
 * @deprecated
 */
#[TypeScript]
final class RootShareData extends Data
{
    use OptionalOrMissing;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly ShareStatus $status,
    ) {}

    /**
     * The share as its Resource gives it.
     */
    public static function fromShare(Share $share): self
    {
        return self::from($share->asResource());
    }
}
