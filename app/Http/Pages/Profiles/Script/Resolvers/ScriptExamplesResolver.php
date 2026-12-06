<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\Resolver;
use App\Scripts\Data\ScriptExample;
use App\Scripts\ScriptExampleLibrary;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends Resolver<list<ScriptExample>>
 */
#[Scoped]
final class ScriptExamplesResolver extends Resolver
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
