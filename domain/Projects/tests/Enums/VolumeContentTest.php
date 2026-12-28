<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Enums;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Projects\Enums\VolumeContent;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(VolumeContent::class)]
final class VolumeContentTest extends EngineTestCase
{
    #[TestWith(['repository', VolumeContent::ProjectFolder])]
    #[TestWith(['restore', VolumeContent::ProjectFolder])]
    #[TestWith(['separate-copy', VolumeContent::ProjectCopy])]
    #[TestWith(['worktree', VolumeContent::ProjectCopy])]
    #[TestWith(['clean-copies', VolumeContent::ProjectCopy])]
    #[TestWith(['restore-test', VolumeContent::BackupTest])]
    #[TestWith(['scratch', VolumeContent::AgentFiles])]
    #[TestWith(['temporary', VolumeContent::TemporaryFiles])]
    public function test_a_volume_holds_what_it_was_made_for(string $purpose, VolumeContent $content): void
    {
        $this->assertSame($content, VolumeContent::ofPurpose(new Some($purpose)));
    }

    public function test_a_volume_without_a_label_is_the_docker_of_a_project(): void
    {
        $this->assertSame(VolumeContent::ProjectDocker, VolumeContent::ofPurpose(new None()));
    }
}
