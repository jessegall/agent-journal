<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Scripts\Data\ScriptCompilationData;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Override;

/**
 * The check of the script's working copy: its problems and its flow.
 *
 * @implements PageResolver<ScriptCompilationData>
 */
final readonly class ScriptCompilationDataResolver implements PageResolver
{
    public function __construct(private ScriptRequest $request) {}

    /**
     * The check of the working copy.
     */
    #[Override]
    public function resolve(): ScriptCompilationData
    {
        $script = $this->request->record();
        $source = $script->workingCopy();

        return ScriptCompilationData::ofSource($source);
    }
}
