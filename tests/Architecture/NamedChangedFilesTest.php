<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\Exceptions\ChangedFilesMissing;

/**
 * Which files a run of the code rules judges when it names the changed ones.
 */
final class NamedChangedFilesTest extends TestCase
{
    public function test_names_are_split_at_a_space_and_at_a_new_line(): void
    {
        $this->assertSame(
            ['composer.json', 'artisan', 'phpunit.xml'],
            self::namedFilesOf("composer.json artisan\nphpunit.xml\n"),
        );
    }

    public function test_no_names_judge_every_file(): void
    {
        $this->assertSame([], self::namedFilesOf("\n"));
    }

    public function test_a_file_that_is_gone_may_stand_beside_one_that_exists(): void
    {
        $this->assertSame(['app/Gone.php', 'artisan'], self::namedFilesOf("app/Gone.php\nartisan"));
    }

    public function test_names_that_fit_no_file_are_refused(): void
    {
        $this->expectException(ChangedFilesMissing::class);

        self::namedFilesOf('app/Gone.php,artisan');
    }
}
