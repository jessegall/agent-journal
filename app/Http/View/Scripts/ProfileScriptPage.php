<?php

declare(strict_types=1);

namespace App\Http\View\Scripts;

use App\Http\Pages\Attributes\Resolver;
use App\Profiles\Data\ProfileScriptData;
use App\Scripts\Resolvers\ProfileScriptResolver;
use App\Scripts\Resolvers\ScriptProfileKeyResolver;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The script page of one profile: its draft and the language the editor highlights, completes and checks.
 */
#[TypeScript]
final class ProfileScriptPage extends Data
{
    public function __construct(
        #[Resolver(ScriptProfileKeyResolver::class)]
        public readonly string $profile,
        #[Resolver(ProfileScriptResolver::class)]
        public readonly ProfileScriptData $script,
    ) {}
}
