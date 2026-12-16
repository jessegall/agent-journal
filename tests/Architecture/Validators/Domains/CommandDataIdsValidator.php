<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A command's Data that holds an id: every id is a parameter of the command, and its Data holds only the record's own
 * values. Each finding is "<Data class>::$<property>".
 *
 * @extends CodeValidator<string>
 */
final readonly class CommandDataIdsValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * The id name.
     */
    private const string ID_NAME = '/^id$|Ids?$/';

    /**
     * The used.
     */
    private const string USED = 'used';

    /**
     * The holds id.
     */
    private const string HOLDS_ID = 'id';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'command-data-ids:1';
    }

    /**
     * The Data classes the file's commands take, as "used<TAB>Class", and the id properties of the file's Data classes,
     * as "id<TAB>Class<TAB>property".
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $constructor = $class->getMethod('__construct');

            if ($constructor === null || $class->name === null || ! $class->extends instanceof Name) {
                continue;
            }

            $parent = $class->extends->getLast();

            $facts = [
                ...$facts,
                ...self::factsOf($class->name->toString(), $parent, $constructor),
            ];
        }

        return $facts;
    }

    /**
     * Each id property of a Data class that a command takes.
     *
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $used = [];
        $findings = [];

        foreach ($all as $fact) {
            $segments = explode("\t", $fact);

            if ($segments[0] === self::USED) {
                $used[$segments[1]] = true;
            }
        }

        foreach ($all as $fact) {
            $segments = explode("\t", $fact);

            if ($segments[0] === self::HOLDS_ID && isset($used[$segments[1]])) {
                $findings[] = "{$segments[1]}::\${$segments[2]}";
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Move each id onto the command as its own parameter, with #[Target] or #[Child] where the bus loads it; '
            .'a command\'s Data holds only the record\'s own values.';
    }

    /**
     * The facts of one class: the Data types a command's constructor takes, or a Data class's id properties.
     *
     * @param  string  $class
     * @param  string  $parent
     * @param  ClassMethod  $constructor
     * @return list<string>
     */
    private static function factsOf(string $class, string $parent, ClassMethod $constructor): array
    {
        $facts = [];

        foreach ($constructor->params as $parameter) {
            $type = $parameter->type instanceof Name ? $parameter->type->getLast() : '';

            $name = $parameter->var instanceof Variable && is_string($parameter->var->name)
                ? $parameter->var->name
                : '';

            $isCommandData = str_ends_with($parent, 'Command') && str_ends_with($type, 'Data');
            $isDataId = $parent === 'Data' && self::regexMatch(self::ID_NAME, $name) === 1;

            if ($isCommandData) {
                $facts[] = self::USED."\t{$type}";
            }

            if ($isDataId) {
                $facts[] = self::HOLDS_ID."\t{$class}\t{$name}";
            }
        }

        return $facts;
    }

    // ----------[ Tests ]----------

    /**
     * A command's Data holding an id is found.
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
                        'ids in a command\'s Data are found; an id in Data no command takes is not',
                        [
                            'tests/Fixtures/CommandDataIds',
                        ],
                        [
                            'ShelveBookData::$authorId',
                            'ShelveBookData::$tagIds',
                        ],
                    ),
                ];
            }
        };
    }
}
