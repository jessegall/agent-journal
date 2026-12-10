<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Scripts\Http\Requests\ScriptRequest;

/**
 * The script the address names, as the reader beside the list shows it.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class ScriptReaderResolver implements PageResolver
{
    private const string OWNER = 'Owner';

    public function __construct(private ScriptRequest $request) {}

    /**
     * The script's reader.
     */
    public function resolve(): RecordReaderData
    {
        $script = $this->request->script();

        return RecordReaderData::titled($script->name)
            ->withField(self::OWNER, $script->actor_id)
            ->withBody($script->source);
    }
}
