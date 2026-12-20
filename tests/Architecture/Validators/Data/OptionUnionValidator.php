<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Override;
use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A type that is a value or None: nothing makes its reader look whether the value is there. Each fault is
 * "line<TAB>type".
 *
 * @extends CodeValidator<string>
 */
final readonly class OptionUnionValidator extends CodeValidator
{
    /**
     * The two sides of an Option, which no type names beside another.
     */
    private const array SIDES = [None::class, Some::class];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, UnionType::class) as $union) {
            if (array_any($union->types, self::isSide(...))) {
                $names = array_map(self::nameOf(...), $union->types);

                $faults[] = $union->getStartLine()."\t".implode('|', $names);
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A value that may be missing is an Option, so its reader has to unpack it: give Option in place of a value '
            .'or None, and leave the fallback to the caller, with getOrElse() or getOrCall().';
    }

    /**
     * Whether the type is None or Some.
     */
    private static function isSide(Node $type): bool
    {
        return $type instanceof Name && in_array($type->toString(), self::SIDES, true);
    }

    /**
     * The type by its short name.
     */
    private static function nameOf(Node $type): string
    {
        return match (true) {
            $type instanceof Name => $type->getLast(),
            $type instanceof Identifier => $type->toString(),
            default => 'a combined type',
        };
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say.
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
                        'a result, a parameter and a property that are a value or None are found; an Option and None alone are not',
                        ['tests/Fixtures/OptionUnions'],
                        ["19\tBook|None", "21\tNone|Some", "29\tBook|None"],
                    ),
                ];
            }
        };
    }
}
