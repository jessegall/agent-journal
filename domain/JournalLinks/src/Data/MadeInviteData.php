<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use Illuminate\Support\Carbon;
use SensitiveParameter;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A new invite with its link, which is given this once and never again.
 */
#[TypeScript]
final class MadeInviteData extends JournalData
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        #[SensitiveParameter]
        public readonly string $link,
        public readonly Carbon $expiresAt,
    ) {}
}
