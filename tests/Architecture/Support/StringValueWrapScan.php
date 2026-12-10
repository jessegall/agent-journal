<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Values\Contracts\StringValue;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every X::fromString($object->property) call: what StringValueWrapTest reads to find a property that should hold its
 * value object through a cast instead of being wrapped where it is read.
 *
 * @extends ArchitectureValidator<array{line: int, class: string}>
 */
final readonly class StringValueWrapScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'string-value-wraps-2';
    }

    public function collect(ParsedFile $file): array
    {
        $calls = NodeIndex::findInstanceOf($file->statements, StaticCall::class);
        $wraps = array_filter($calls, self::wrapsProperty(...));

        return array_values(array_map(self::findingOf(...), $wraps));
    }

    private static function wrapsProperty(StaticCall $call): bool
    {
        if ($call->isFirstClassCallable()) {
            return false;
        }

        $isFromString = $call->name instanceof Identifier && $call->name->toString() === 'fromString';
        $argument = $call->getArgs()[0]->value ?? null;
        $isProperty = $argument instanceof PropertyFetch || $argument instanceof NullsafePropertyFetch;

        return $isFromString && $isProperty && $call->class instanceof Name;
    }

    /**
     * @return array{line: int, class: string}
     */
    private static function findingOf(StaticCall $call): array
    {
        $class = $call->class instanceof Name ? $call->class->toString() : '';

        return ['line' => $call->getStartLine(), 'class' => $class];
    }

    // ----------[ Tests ]----------

    /**
     * A model column or a Data property that holds a string value, such as a profile key, is typed as it through a cast,
     * so no caller wraps it with fromString() where it is read.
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
                return [new FixtureCase('a property wrapped in its string value is found and plain text is not', ['tests/Deprecated/Fixtures/StringValueWraps'], [['line' => 16, 'class' => 'Tests\Fixtures\StringValueWraps\NoteKey']]), new FixtureCase('no caller wraps a property in its string value', ['tests/Deprecated/Fixtures/StringValueWraps'], [['line' => 16, 'class' => 'Tests\Fixtures\StringValueWraps\NoteKey']])];
            }

            private const string FIXTURES = 'tests/Deprecated/Fixtures/StringValueWraps';

            public function test_a_property_wrapped_in_its_string_value_is_found_and_plain_text_is_not(): void
            {
                $this->assertSame([self::FIXTURES.'/NoteKeyWrap.php:16'], self::wrapsIn([base_path(self::FIXTURES)]));
            }

            public function test_no_caller_wraps_a_property_in_its_string_value(): void
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];

                $this->assertNoResults(self::wrapsIn($folders), 'Type the property as its value object through a cast.');
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function wrapsIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(StringValueWrapScan::class, $folders) as $path => $findings) {
                    foreach ($findings as $finding) {
                        if (Reflector::extendsType($finding['class'], StringValue::class)) {
                            $relativePath = str_replace(base_path().'/', '', $path);
                            $found[] = $relativePath.':'.$finding['line'];
                        }
                    }
                }

                sort($found);

                return $found;
            }
        };
    }
}
