<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\OldCodeWordsValidator;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\TestCase;

/**
 * Version 6 is the new version: no name holds the words this test lists, and no comment calls code old or kept until a
 * cutover. Only another program's own words for its older protocol stay, in the files listed with their reason.
 */
final class OldCodeWordsTest extends TestCase
{
    public function test_no_name_or_comment_marks_code_as_old(): void
    {
        $found = ArchitectureTester::findingsOf(OldCodeWordsValidator::class);

        $this->assertNoResults($found);
    }

    public function test_an_old_name_and_an_old_comment_are_found(): void
    {
        $source = "<?php\n// The old parser's answer, kept for now.\nfinal class LegacyCard {}\nfunction fresh(): void {}\n";

        $this->assertSame([2, 3], self::oldMarksIn($source));
    }

    public function test_old_words_in_a_string_are_ignored(): void
    {
        $source = '<?php $message = "LegacyCard uses the old parser";';

        $this->assertSame([], self::oldMarksIn($source));
    }

    /**
     * The lines where a declared name or a comment marks code as old.
     *
     * @return list<int>
     */
    private static function oldMarksIn(string $source): array
    {
        $file = ParsedFile::fromCode(base_path('snippet.php'), $source);
        $faults = new OldCodeWordsValidator()->collect($file);

        return array_map(fn (string $fault) => (int) explode("\t", $fault)[0], $faults);
    }
}
