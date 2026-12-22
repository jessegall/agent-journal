<?php

declare(strict_types=1);

namespace Tests\Fixtures\Publishing;

use App\Engine\Publishing\Contracts\AgentFileSource;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Enums\PublicationRoot;
use Override;

/**
 * A source that gives one skill at skills/Code-Commandments/SKILL.md.
 */
final readonly class ProjectSkillFixtureSource implements AgentFileSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filesFor(PublicationRequest $request): array
    {
        $path = PublicationPath::of(PublicationRoot::DriverHome, 'skills/Code-Commandments/SKILL.md');

        return [AgentFile::of($path, 'project text', PublicationMode::Automatically)];
    }
}
