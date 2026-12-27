<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;
use Override;

/**
 * The script the address names, for the editor of its source.
 *
 * @implements PageResolver<ScriptResource>
 */
final readonly class ScriptResourceResolver implements PageResolver, PlacedResolver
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
     * The script with its source.
     */
    #[Override]
    public function resolve(): ScriptResource
    {
        $script = $this->request->record();

        return $script->asResource();
    }
}
