<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The lines of a file where a comment stands inside a method's parameter list, by line number; a parameter's meaning
 * belongs in the method's doc block, and only the divider of a constructor's section is allowed there.
 *
 * @extends ArchitectureValidator<int>
 */
final readonly class ParameterCommentScan extends ArchitectureValidator
{
    private const string LIST_START = '/function\s+\w+\(\s*$/';

    private const string LIST_END = '/^\s*\)/';

    private const string COMMENT = '/^\s*(\/\/|\/\*|#(?!\[))/';

    private const string DIVIDER = '----------[';

    public function key(): string
    {
        return 'parameter-comments-1';
    }

    public function collect(ParsedFile $file): array
    {
        $lines = explode("\n", $file->code);
        $isInList = false;
        $found = [];

        foreach ($lines as $index => $line) {
            if (self::regexMatch(self::LIST_START, $line) === 1) {
                $isInList = true;

                continue;
            }

            if ($isInList && self::regexMatch(self::LIST_END, $line) === 1) {
                $isInList = false;
            }

            if ($isInList && $this->isComment($line)) {
                $found[] = $index + 1;
            }
        }

        return $found;
    }

    private function isComment(string $line): bool
    {
        $isComment = self::regexMatch(self::COMMENT, $line) === 1;

        return $isComment && ! str_contains($line, self::DIVIDER);
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a comment among parameters is reported and a divider is not', ['tests/Fixtures/ParameterComments'], [16])];
    }
}
