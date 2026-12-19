<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Engine\Data\CommandData;
use Override;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Data\CommandDataWriter;

/**
 * A command's Data is made in one way, which checks it: with its own new(...), or from a request. Its constructor, an array
 * handed to from(), factory() and collect() leave the checks out or repeat them.
 *
 * @extends CodeValidator<array{type: string, name: string, value: string}>
 */
final readonly class CommandDataValidator extends CodeValidator
{
    /**
     * The methods no command's Data is made with.
     */
    private const array REFUSED_METHODS = ['factory', 'collect'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'command-data:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = ProjectNameReader::projectPath($file->path, base_path());
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->namespacedName !== null && $class->extends !== null) {
                $facts[] = [
                    'type' => 'class',
                    'name' => $class->namespacedName->toString(),
                    'value' => $class->extends->toString(),
                ];
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, New_::class) as $new) {
            if ($new->class instanceof Name) {
                $facts[] = self::makingOf(self::madeClassOf($new->class), 'new X(...)', "{$path}:{$new->getStartLine()}");
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, StaticCall::class) as $call) {
            $method = $call->name instanceof Identifier ? $call->name->toString() : '';
            $isKeyed = $method === 'from' && ($call->args[0]->value ?? null) instanceof Array_;

            if ($call->class instanceof Name && ($isKeyed || in_array($method, self::REFUSED_METHODS, true))) {
                $facts[] = self::makingOf($call->class, "{$method}(...)", "{$path}:{$call->getStartLine()}");
            }
        }

        return $facts;
    }

    /**
     * The class the name stands for: the one it is written in for self and static.
     */
    private static function madeClassOf(Name $name): Name
    {
        if (! in_array($name->toLowerString(), ['self', 'static'], true)) {
            return $name;
        }

        $class = $name;

        while ($class !== null && ! $class instanceof Class_) {
            $class = $class->getAttribute('parent');
        }

        return $class->namespacedName ?? $name;
    }

    /**
     * The fact that a class is made there in this way.
     *
     * @param  Name  $class
     * @param  string  $method
     * @param  string  $location
     * @return array{type: string, name: string, value: string}
     */
    private static function makingOf(Name $class, string $method, string $location): array
    {
        return [
            'type' => 'made',
            'name' => $class->toString(),
            'value' => "{$location}\t{$class->getLast()} with {$method}",
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $every = array_merge([], ...array_values($facts));
        $classes = array_filter($every, static fn (array $fact): bool => $fact['type'] === 'class');
        $parents = array_column($classes, 'value', 'name');
        $findings = [];

        foreach ($every as $fact) {
            if ($fact['type'] === 'made' && self::isCommandData($fact['name'], $parents)) {
                $findings[] = $fact['value'];
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * Whether the class is a command's Data, also further up.
     *
     * @param  string  $name
     * @param  array<string, string>  $parents
     * @return bool
     */
    private static function isCommandData(string $name, array $parents): bool
    {
        $parent = $parents[$name] ?? null;

        return $parent === CommandData::class || ($parent !== null && self::isCommandData($parent, $parents));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Make the Data of a command with its own new(...), which checks it. Fix an array handed to from() with php tools/refactor command-data --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new CommandDataWriter();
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
                        'A Data of a command made past its checks is found; its own new, a request and another Data are not.',
                        ['tests/Fixtures/CommandData'],
                        [
                            "tests/Fixtures/CommandData/Mailroom.php:14\tParcelData with from(...)",
                            "tests/Fixtures/CommandData/Mailroom.php:19\tParcelData with new X(...)",
                            "tests/Fixtures/CommandData/Mailroom.php:24\tParcelData with collect(...)",
                            "tests/Fixtures/CommandData/ParcelData.php:32\tParcelData with new X(...)",
                        ],
                    ),
                ];
            }
        };
    }
}
