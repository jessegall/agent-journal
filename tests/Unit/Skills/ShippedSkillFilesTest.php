<?php

declare(strict_types=1);

namespace Tests\Unit\Skills;

use App\Skills\Contracts\Skill;
use App\Skills\Shipped\AccessSkill;
use App\Skills\Shipped\JournalSkill;
use App\Skills\Shipped\ProfilesSkill;
use App\Skills\Shipped\ShellSkill;
use App\Skills\Shipped\SkillsSkill;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Assertions\AssertsShippedSkillFiles;
use Tests\TestCase;

/**
 * Every skill core ships names its Markdown file and renders from it: its purpose and every ## heading of the file are
 * published, in the file's order.
 */
final class ShippedSkillFilesTest extends TestCase
{
    use AssertsShippedSkillFiles;

    /**
     * @return iterable<string, array{class-string<Skill>, string, string}>
     */
    public static function shippedSkills(): iterable
    {
        yield 'Journal' => [JournalSkill::class, '', 'resources/skills/core/journal.md'];

        yield 'Profiles' => [ProfilesSkill::class, '', 'resources/skills/core/profiles.md'];

        yield 'Shell' => [
            ShellSkill::class,
            'Commands run through the journal, which keeps their output.',
            'resources/skills/core/shell.md',
        ];

        yield 'Skills' => [SkillsSkill::class, '', 'resources/skills/core/skills.md'];

        yield 'Access' => [
            AccessSkill::class,
            'Access decides who may use the journal and what an agent may do.',
            'resources/skills/core/access.md',
        ];
    }

    /**
     * @param  class-string<Skill>  $class
     */
    #[DataProvider('shippedSkills')]
    public function test_a_shipped_skill_publishes_its_purpose_and_every_heading_of_its_file(
        string $class,
        string $purpose,
        string $file,
    ): void {
        $this->assertPublishesItsFile($class, $purpose, base_path(), $file);
    }
}
