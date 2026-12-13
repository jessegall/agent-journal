<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Engine\Data\Contextual;
use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A class that carries the mark of a menu says so by implementing Contextual, so no class carries a menu its own way.
 * Each finding is a class with a contextMenu property that does not implement it.
 *
 * @extends CodeValidator<string>
 */
final readonly class ContextualDataValidator extends CodeValidator
{
    /**
     * The property that holds the mark of a menu.
     */
    private const string MARK_PROPERTY = 'contextMenu';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'contextual-data:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();
            $isFound = $name !== null && self::carriesMarkAlone($file, $name);

            if ($isFound) {
                $findings[] = "{$name} has a contextMenu property but does not implement Contextual";
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Implement App\Engine\Data\Contextual on each class that carries the mark of a menu.';
    }

    // ----------[ Internals ]----------

    /**
     * Whether the class has the mark's property without implementing Contextual.
     */
    private static function carriesMarkAlone(ParsedFile $file, string $name): bool
    {
        $reflector = $file->reflectorOf($name);

        return $reflector->isDefined() && $reflector->get()->hasProperty(self::MARK_PROPERTY) && ! $reflector->get()->implements(Contextual::class);
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                        'a class with the mark that is not Contextual is found, and a Contextual one is left',
                        [
                            'tests/Fixtures/ContextualData',
                        ],
                        [
                            'Tests\Fixtures\ContextualData\LooseNoteData has a contextMenu property but does not implement Contextual',
                        ],
                    ),
                ];
            }
        };
    }
}
