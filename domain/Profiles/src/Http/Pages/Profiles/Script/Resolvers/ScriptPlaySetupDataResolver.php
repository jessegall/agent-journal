<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Script\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Scripts\Drivers\ScriptTest\ScriptRecordingStore;
use Illuminate\Container\Attributes\Scoped;

/**
 * The recorded hooks a test can play, by protocol, read when the test controls open.
 *
 * @extends PageDataResolver<array<string, list<string>>>
 */
#[Scoped]
final class ScriptPlaySetupDataResolver extends PageDataResolver
{
    public function __construct(private readonly ScriptRecordingStore $recordings) {}

    /**
     * @return array<string, list<string>>
     */
    protected function resolveValue(): array
    {
        return array_map(array_keys(...), $this->recordings->playInputs());
    }
}
