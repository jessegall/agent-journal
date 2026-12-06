<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Scripts\ProfileScriptRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The key of the profile the script page names.
 *
 * @extends Resolver<string>
 */
#[Scoped]
final class ScriptProfileResolver extends Resolver
{
    public function __construct(private readonly ProfileScriptRequest $request) {}

    protected function resolveValue(): string
    {
        return $this->request->profileKey()->key;
    }
}
