<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Script\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Profiles\Http\Requests\Scripts\ProfileScriptRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The key of the profile the script page names.
 *
 * @extends PageDataResolver<string>
 */
#[Scoped]
final class ScriptProfileDataResolver extends PageDataResolver
{
    public function __construct(private readonly ProfileScriptRequest $request) {}

    protected function resolveValue(): string
    {
        return $this->request->profileKey()->key;
    }
}
