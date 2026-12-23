<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A domain that builds a command of another domain, wherever it does: the commands of a domain are its own, and its Api
 * offers the whole action. The name of a foreign command may stand as an address, as in a menu. Each fault is
 * "line<TAB>builds Command".
 *
 * @extends CodeValidator<string>
 */
final readonly class ForeignCommandValidator extends CodeValidator
{
    /**
     * The domain a class belongs to, as its first group, also inside a fixture.
     */
    private const string MODULE = '/^(.*?Domain\\\\(?:Core\\\\)?\w+)\\\\/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'foreign-command:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return self::domainCode();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $module = self::moduleOf($class->namespacedName?->toString() ?? '');

            foreach ([New_::class, StaticCall::class] as $type) {
                foreach (NodeIndex::findInstanceOf($class, $type) as $built) {
                    $command = $built->class instanceof Name ? DomainDependencyReader::fullNameOf($built->class) : '';
                    $owner = self::moduleOf($command);

                    if (str_ends_with($command, 'Command') && $module !== '' && $owner !== '' && $owner !== $module) {
                        $faults["{$built->getStartLine()}\tbuilds ".class_basename($command)] = true;
                    }
                }
            }
        }

        return array_map(strval(...), array_keys($faults));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Call the whole action on the Api of the domain that owns the command; add it there when the ladder in '
            .'section 3 of the guideline allows it.';
    }

    /**
     * The domain the class belongs to; empty for a class of none.
     */
    private static function moduleOf(string $class): string
    {
        return self::regexMatch(self::MODULE, $class, $match) === 1 ? $match[1] : '';
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a foreign command is found where it is built; its name alone and an own command are not',
                        ['tests/Fixtures/ForeignCommands'],
                        ["14\tbuilds LendBookCommand", "15\tbuilds LendBookCommand"],
                    ),
                ];
            }
        };
    }
}
