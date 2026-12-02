<?php

declare(strict_types=1);

namespace App\Scripts\Resolvers;

use App\Http\Requests\Scripts\ProfileScriptRequest;
use App\Resolvers\Resolver;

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
