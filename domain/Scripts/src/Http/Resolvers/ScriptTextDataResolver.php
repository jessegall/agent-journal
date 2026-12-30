<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Scripts\Data\ScriptTextData;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Models\Script;
use Override;

/**
 * The text of the script the address names, for its editor.
 *
 * @implements PageResolver<ScriptTextData>
 */
final readonly class ScriptTextDataResolver implements PageResolver, PlacedResolver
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
     * The script's text.
     */
    #[Override]
    public function resolve(): ScriptTextData
    {
        $script = $this->request->record();

        return ScriptTextData::from([
            'id' => $script->id,
            'source' => $script->source,
        ]);
    }
}
