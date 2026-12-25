<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use Illuminate\Support\Carbon;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A new invite with its link, which is given this once and never again.
 */
#[TypeScript]
final class MadeInviteData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $label
     * @param  string  $link
     * @param  Carbon  $expiresAt
     * @param  bool  $isTemporary  whether the link stops working once the tunnel starts again
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $label,
        #[SensitiveParameter]
        public readonly string $link,
        public readonly Carbon $expiresAt,
        public readonly bool $isTemporary,
    ) {}
}
