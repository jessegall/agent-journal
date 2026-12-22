<?php

declare(strict_types=1);

namespace Tests\Fixtures\Publishing;

use App\Engine\Publishing\Contracts\YieldingFileSource;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Enums\PublicationRoot;
use Override;

/**
 * A source that gives one skill at skills/other/SKILL.md.
 */
final readonly class OtherPluginFixtureSource implements YieldingFileSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filesFor(PublicationRequest $request): array
    {
        $path = PublicationPath::of(PublicationRoot::DriverHome, 'skills/other/SKILL.md');

        return [AgentFile::of($path, 'other text', PublicationMode::Automatically)];
    }
}
