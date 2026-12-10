<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Script\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Scripts\Drivers\ScriptTest\ScriptRecordingStore;
use Illuminate\Container\Attributes\Scoped;

/**
 * The editable input of every recorded hook, by protocol and hook, read when the test controls open.
 *
 * @extends PageDataResolver<array<string, array<string, string>>>
 */
#[Scoped]
final class ScriptTestInputsDataResolver extends PageDataResolver
{
    public function __construct(private readonly ScriptRecordingStore $recordings) {}

    /**
     * @return array<string, array<string, string>>
     */
    protected function resolveValue(): array
    {
        return $this->recordings->playInputs();
    }
}
