<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Script\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Scripts\Data\ScriptExample;
use Domain\Scripts\Support\ScriptExampleLibrary;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<list<ScriptExample>>
 */
#[Scoped]
final class ScriptExamplesDataResolver extends PageDataResolver
{
    public function __construct(private readonly ScriptExampleLibrary $examples) {}

    /**
     * @return list<ScriptExample>
     */
    protected function resolveValue(): array
    {
        return $this->examples->all();
    }
}
