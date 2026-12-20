<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Resources\ScriptResource;
use Override;

/**
 * The script the address names, for the editor of its source.
 *
 * @implements PageResolver<ScriptResource>
 */
final readonly class ScriptResourceResolver implements PageResolver
{
    public function __construct(private ScriptRequest $request) {}

    /**
     * The script with its source.
     */
    #[Override]
    public function resolve(): ScriptResource
    {
        $script = $this->request->record();

        return $script->asResource();
    }
}
