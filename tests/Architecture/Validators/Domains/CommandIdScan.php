<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Bus\Command;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each command's id properties, such as inboxId or agentIds, each model class, and the ids each scope reads: a scope
 * class's conventional path and a model scope's parameters, as the model index and the core naming rule read them.
 *
 * @phpstan-type CommandIds array{fact: 'command', class: string, line: int, ids: list<string>}
 * @phpstan-type ModelClass array{fact: 'model', class: string}
 * @phpstan-type ScopeIds array{fact: 'scope', class: string, line: int, ids: list<string>}
 *
 * @extends CodeValidator<CommandIds|ModelClass|ScopeIds>
 */
final readonly class CommandIdScan extends CodeValidator
{
    /**
     * The id name.
     */
    private const string ID_NAME = '/^[a-z][A-Za-z]*Ids?$/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'command-ids-3';
    }

    /**
     * @param  ParsedFile  $file
     * @return list<CommandIds|ModelClass|ScopeIds>
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if (ParsedFile::extendsType($name, Model::class) && ! $class->isAbstract()) {
                $facts[] = [
                    'fact' => 'model',
                    'class' => $name,
                ];
            }

            if (ParsedFile::extendsType($name, Model::class)) {
                array_push($facts, ...self::modelScopesOf($class, $name));
            }

            if (ParsedFile::matchesType($name, Command::class) && ! $class->isAbstract()) {
                $facts[] = [
                    'fact' => 'command',
                    'class' => $name,
                    'line' => $class->getStartLine(),
                    'ids' => self::idsOf($class),
                ];
            }
        }

        return $facts;
    }

    /**
     * Each scope method of the model that takes an id or a list of ids, with the names of those parameters.
     *
     * @param  Class_  $class
     * @param  string  $name
     * @return list<ScopeIds>
     */
    private static function modelScopesOf(Class_ $class, string $name): array
    {
        $scopes = [];

        foreach ($class->getMethods() as $method) {
            $ids = array_values(array_filter(array_map(self::nameOf(...), $method->params), self::isIdName(...)));

            if (self::isScope($method) && $ids !== []) {
                $scopes[] = [
                    'fact' => 'scope',
                    'class' => "{$name}::{$method->name}",
                    'line' => $method->getStartLine(),
                    'ids' => $ids,
                ];
            }
        }

        return $scopes;
    }

    /**
     * @param  ClassMethod  $method
     * @return bool
     */
    private static function isScope(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === Scope::class) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  Param  $parameter
     * @return string
     */
    private static function nameOf(Param $parameter): string
    {
        if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return '';
    }

    /**
     * @param  string  $name
     * @return bool
     */
    private static function isIdName(string $name): bool
    {
        return self::regexMatch(self::ID_NAME, $name) === 1;
    }

    /**
     * The names of the constructor's promoted properties that hold an id or a list of ids; a stack target names the
     * stack of one session, so it gives sessionId.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function idsOf(Class_ $class): array
    {
        $ids = [];

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            $name = self::nameOf($parameter);
            $isId = $parameter->flags !== 0 && self::isIdName($name);

            if ($isId) {
                $ids[] = $name;
            }

            if (self::isStackTarget($parameter)) {
                $ids[] = 'sessionId';
            }
        }

        return $ids;
    }

    /**
     * @param  Param  $parameter
     * @return bool
     */
    private static function isStackTarget(Param $parameter): bool
    {
        return $parameter->flags !== 0
            && $parameter->type instanceof Name
            && $parameter->type->getLast() === 'StackTarget';
    }

    // ----------[ Tests ]----------

    /**
     * The scan only gathers the facts the model index and the core naming rule read.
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
                    new FixtureCase('core writes no domain model name (2)', [
                        'tests/Fixtures/CoreDomainText',
                        'tests/Fixtures/CoreDomainModelNames',
                    ], []),
                    new FixtureCase('a domain model name in a core name is found (2)', [
                        'tests/Fixtures/CoreDomainText',
                        'tests/Fixtures/CoreDomainModelNames',
                    ], []),
                ];
            }
        };
    }
}
