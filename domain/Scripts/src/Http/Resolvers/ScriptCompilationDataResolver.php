<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Scripts\Data\ScriptCompilationData;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Models\Script;
use Override;

/**
 * The check of the script's working copy: its problems and its flow.
 *
 * @implements PageResolver<ScriptCompilationData>
 */
final readonly class ScriptCompilationDataResolver implements PageResolver, PlacedResolver
{
    public function __construct(private ScriptRequest $request) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Script::class, $this->request->recordId());
    }

    /**
     * The check of the working copy.
     */
    #[Override]
    public function resolve(): ScriptCompilationData
    {
        $script = $this->request->record();
        $source = $script->source;

        return ScriptCompilationData::ofSource($source);
    }
}
