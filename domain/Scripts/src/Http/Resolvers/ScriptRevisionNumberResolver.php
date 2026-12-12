<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Scripts\Http\Requests\ScriptRequest;

/**
 * The number of the script's last saved revision; zero before the first.
 *
 * @implements PageResolver<int>
 */
final readonly class ScriptRevisionNumberResolver implements PageResolver
{
    public function __construct(private ScriptRequest $request) {}

    /**
     * The last revision's number.
     */
    public function resolve(): int
    {
        return $this->request->record()->lastRevisionNumber();
    }
}
