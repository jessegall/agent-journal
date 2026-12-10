<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The script editor of one profile: its shared draft, checked against the current language.
 *
 * @deprecated
 */
#[TypeScript]
final class ProfileScriptData extends Data
{
    public function __construct(
        public readonly ProfileDraftData $draft,
    ) {}
}
