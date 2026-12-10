<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Skills;

use App\Deprecated\Skills\Contracts\Skill;
use App\Deprecated\Skills\Shipped\AccessSkill;
use App\Deprecated\Skills\Shipped\InboxesSkill;
use App\Deprecated\Skills\Shipped\JournalSkill;
use App\Deprecated\Skills\Shipped\ProcessesSkill;
use App\Deprecated\Skills\Shipped\ShellReadersSkill;
use App\Deprecated\Skills\Shipped\ShellSkill;
use App\Deprecated\Skills\Shipped\SkillsSkill;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\Support\Assertions\AssertsShippedSkillFiles;
use Tests\Deprecated\TestCase;

/**
 * Every skill core ships names its Markdown file and renders from it: its purpose and every ## heading of the file are
 * published, in the file's order.
 */
final class ShippedSkillFilesTest extends TestCase
{
    use AssertsShippedSkillFiles;

    /**
     * @return iterable<string, array{class-string<Skill>, string}>
     */
    public static function shippedSkills(): iterable
    {
        yield 'Journal' => [JournalSkill::class, 'resources/skills/core/journal.md'];
        yield 'Processes' => [ProcessesSkill::class, 'resources/skills/core/processes.md'];
        yield 'Shell readers' => [ShellReadersSkill::class, 'resources/skills/core/shell-readers.md'];
        yield 'Shell' => [
            ShellSkill::class,
            'resources/skills/core/shell.md',
        ];
        yield 'Skills' => [SkillsSkill::class, 'resources/skills/core/skills.md'];
        yield 'Inboxes' => [InboxesSkill::class, 'resources/skills/core/inboxes.md'];
        yield 'Access' => [
            AccessSkill::class,
            'resources/skills/core/access.md',
        ];
    }

    /**
     * @param  class-string<Skill>  $class
     */
    #[DataProvider('shippedSkills')]
    public function test_a_shipped_skill_publishes_its_purpose_and_every_heading_of_its_file(
        string $class,
        string $file,
    ): void {
        $this->assertPublishesItsFile($class, base_path(), $file);
    }
}
