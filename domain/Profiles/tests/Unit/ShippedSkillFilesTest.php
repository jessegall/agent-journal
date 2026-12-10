<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Unit;

use Domain\Profiles\Support\Skills\ProfilesSkill;
use Domain\Profiles\Support\Skills\ScriptEditorSkill;
use Domain\Profiles\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\AssertsShippedSkillFiles;

final class ShippedSkillFilesTest extends TestCase
{
    use AssertsShippedSkillFiles;

    public function test_the_profile_skills_publish_every_heading_of_their_files(): void
    {
        $root = base_path('domain/Profiles');

        $this->assertPublishesItsFile(ProfilesSkill::class, $root, 'domain/Profiles/resources/skills/profiles.md');
        $this->assertPublishesItsFile(ScriptEditorSkill::class, $root, 'domain/Profiles/resources/skills/script-editor.md');
    }
}
