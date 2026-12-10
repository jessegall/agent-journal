<?php

declare(strict_types=1);

namespace Tests\Fixtures\ArchitectureTestsThroughValidators;

use PhpParser\ParserFactory;

/**
 * A test that reads a file and parses it itself, which belongs in a validator.
 */
final class ReadsAndParses
{
    public function test_it_judges_a_file_itself(): void
    {
        $code = file_get_contents(__FILE__);
        $tree = (new ParserFactory())->createForNewestSupportedVersion()->parse($code);

        $this->assertNotNull($tree);
    }
}
