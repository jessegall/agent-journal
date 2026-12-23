<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Drivers\Contracts\DisposableDriver;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\Contracts\TerminalDriver;
use Override;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A static method without arguments that a contract or an abstract class asks of its classes: its answer is fixed when the
 * class is written, so it is an attribute on the class. Each fault is "line<TAB>LampPart::title".
 *
 * @extends CodeValidator<string>
 */
final readonly class FixedFactMethodValidator extends CodeValidator
{
    /**
     * The types that keep their static methods: a driver declares itself whole.
     *
     * @var list<class-string>
     */
    private const array KEPT = [
        Driver::class,
        DisposableDriver::class,
        TerminalDriver::class,
        ProviderHookProtocol::class,
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'fixed-fact-method:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            $isContract = $type instanceof Interface_ || $type instanceof Class_ && $type->isAbstract();

            if (! $isContract || in_array($type->namespacedName?->toString(), self::KEPT, true)) {
                continue;
            }

            foreach (array_filter($type->getMethods(), self::returnsFact(...)) as $method) {
                $faults[] = "{$method->getStartLine()}\t{$type->name}::{$method->name}";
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
        return 'A fact fixed when the class is written is an attribute on the class, never a static method a contract asks for. '
            .'Write the attribute and move each with php tools/refactor fact-attributes <Type> <Attribute> <method> --apply';
    }

    /**
     * Whether every class below has to answer the method without being given anything.
     */
    private static function returnsFact(ClassMethod $method): bool
    {
        return $method->isPublic() && $method->isStatic() && $method->stmts === null && $method->params === [];
    }

    // ----------[ Tests ]----------

    /**
     * A contract and an abstract page that ask for a fact are found; what takes an argument, needs the object or has an
     * answer of its own is not.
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
                        'a static method without arguments that a contract or an abstract class asks for is found, and no other',
                        ['tests/Fixtures/FixedFactMethods'],
                        ["15\tLampPage::key", "15\tLampPart::title"],
                    ),
                ];
            }
        };
    }
}
