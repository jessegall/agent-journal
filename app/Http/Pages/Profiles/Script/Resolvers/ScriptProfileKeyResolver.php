<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Scripts\ProfileScriptRequest;

/**
 * The key of the profile the script page names.
 *
 * @extends Resolver<string>
 */
final class ScriptProfileKeyResolver extends Resolver
{
    public function __construct(private readonly ProfileScriptRequest $request) {}

    public function resolve(): string
    {
        return $this->request->profileKey()->key;
    }
}
