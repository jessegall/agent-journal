<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The public methods of a model's Mutations section whose doc comment is missing or runs past two lines of text, each
 * as Class::method; tag lines such as @param and @throws are not counted.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class UndocumentedMutationScan extends ArchitectureValidator
{
    private const int MOST_LINES = 2;

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'undocumented-mutations-1';
    }

    public function collect(ParsedFile $file): array
    {
        $undocumented = [];
        $sections = ModelSectionScan::of($file->code);

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            foreach ($class->getMethods() as $method) {
                if ($class->name === null || ! $method->isPublic() || ! $sections->isMutation($method)) {
                    continue;
                }

                $lines = $this->textLinesOf((string) $method->getDocComment()?->getText());

                if ($lines === 0 || $lines > self::MOST_LINES) {
                    $undocumented[] = $class->name->toString().'::'.$method->name->toString();
                }
            }
        }

        return $undocumented;
    }

    /**
     * How many lines of text the doc comment holds before its first tag.
     */
    private function textLinesOf(string $comment): int
    {
        $lines = 0;

        foreach (explode("\n", $comment) as $line) {
            $text = trim(self::regexReplace('/^\s*(\/\*\*|\*\/|\*)/', '', $line));
            $text = trim(self::regexReplace('/\*\/$/', '', $text));

            if (str_starts_with($text, '@')) {
                break;
            }

            if ($text !== '') {
                $lines++;
            }
        }

        return $lines;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('every model mutation says in one or two lines what it does', ['tests/Deprecated/Fixtures/MutationDocs/FixtureLetter.php'], ['FixtureLetter::send', 'FixtureLetter::archive']), new FixtureCase('a mutation without a documentation comment or with a long one is found', ['tests/Deprecated/Fixtures/MutationDocs/FixtureLetter.php'], ['FixtureLetter::send', 'FixtureLetter::archive'])];
            }
        };
    }
}
