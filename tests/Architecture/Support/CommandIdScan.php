<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Contracts\Command;
use App\Models\Support\Contracts\RootModel;
use App\Projects\ProjectTarget;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\SourcedScope;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each command's id properties, such as inboxId or agentIds, each model class, and the ids each scope reads: a scope
 * class's conventional path and a model scope's parameters. They serve the rules that a command never carries the ids
 * of two models where one is read through the other, and that no scope reads the id of a model that is no root.
 *
 * @phpstan-type CommandIds array{fact: 'command', class: string, line: int, ids: list<string>}
 * @phpstan-type ModelClass array{fact: 'model', class: string}
 * @phpstan-type ScopeIds array{fact: 'scope', class: string, line: int, ids: list<string>}
 *
 * @extends ArchitectureValidator<CommandIds|ModelClass|ScopeIds>
 */
final readonly class CommandIdScan extends ArchitectureValidator
{
    private const string ID_NAME = '/^[a-z][A-Za-z]*Ids?$/';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'command-ids-3';
    }

    /**
     * @return list<CommandIds|ModelClass|ScopeIds>
     */
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if (ParsedFile::extendsType($name, Model::class) && ! $class->isAbstract()) {
                $facts[] = ['fact' => 'model', 'class' => $name];
            }

            if (ParsedFile::extendsType($name, Model::class)) {
                array_push($facts, ...self::modelScopesOf($class, $name));
            }

            $path = self::conventionalPathOf($class);

            if (ParsedFile::matchesType($name, SourcedScope::class) && self::regexMatch(self::ID_NAME, $path) === 1) {
                $facts[] = ['fact' => 'scope', 'class' => $name, 'line' => $class->getStartLine(), 'ids' => [$path]];
            }

            if (ParsedFile::matchesType($name, Command::class) && ! $class->isAbstract()) {
                $facts[] = ['fact' => 'command', 'class' => $name, 'line' => $class->getStartLine(), 'ids' => self::idsOf($class)];
            }
        }

        return $facts;
    }

    /**
     * Each scope method of the model that takes an id or a list of ids, with the names of those parameters.
     *
     * @return list<ScopeIds>
     */
    private static function modelScopesOf(Class_ $class, string $name): array
    {
        $scopes = [];

        foreach ($class->getMethods() as $method) {
            $ids = array_values(array_filter(array_map(self::nameOf(...), $method->params), self::isIdName(...)));

            if (self::isScope($method) && $ids !== []) {
                $scopes[] = ['fact' => 'scope', 'class' => "{$name}::{$method->name}", 'line' => $method->getStartLine(), 'ids' => $ids];
            }
        }

        return $scopes;
    }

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
     * The string a scope class's conventionalPath() returns; empty when it has none.
     */
    private static function conventionalPathOf(Class_ $class): string
    {
        $return = NodeIndex::findFirstInstanceOf($class->getMethod('conventionalPath')->stmts ?? [], Return_::class);

        return $return?->expr instanceof String_ ? $return->expr->value : '';
    }

    private static function nameOf(Param $parameter): string
    {
        return $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';
    }

    private static function isIdName(string $name): bool
    {
        return self::regexMatch(self::ID_NAME, $name) === 1;
    }

    /**
     * The names of the constructor's promoted properties that hold an id or a list of ids; a stack target names the
     * stack of one session, so it gives sessionId.
     *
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

    private static function isStackTarget(Param $parameter): bool
    {
        return $parameter->flags !== 0
            && $parameter->type instanceof Name
            && $parameter->type->getLast() === 'StackTarget';
    }

    // ----------[ Tests ]----------

    /**
     * A command never carries the ids of two related root models, and never a child's id without its root's; a handler
     * reads one record through the other. The project a project target names for its access check stays.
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
                return [new FixtureCase('a command carrying the ids of two related models is found', ['tests/Fixtures/CommandRelatedIds'], [['fact' => 'command', 'class' => 'Tests\Fixtures\CommandRelatedIds\MessageAloneCommand', 'line' => 14, 'ids' => ['messageId']], ['fact' => 'command', 'class' => 'Tests\Fixtures\CommandRelatedIds\MessageOfInboxCommand', 'line' => 14, 'ids' => ['inboxId', 'messageId']], ['fact' => 'command', 'class' => 'Tests\Fixtures\CommandRelatedIds\SessionOfAgentCommand', 'line' => 14, 'ids' => ['agentId', 'sessionId']]]), new FixtureCase('no command carries the ids of two related models', ['tests/Fixtures/CommandRelatedIds'], [['fact' => 'command', 'class' => 'Tests\Fixtures\CommandRelatedIds\MessageAloneCommand', 'line' => 14, 'ids' => ['messageId']], ['fact' => 'command', 'class' => 'Tests\Fixtures\CommandRelatedIds\MessageOfInboxCommand', 'line' => 14, 'ids' => ['inboxId', 'messageId']], ['fact' => 'command', 'class' => 'Tests\Fixtures\CommandRelatedIds\SessionOfAgentCommand', 'line' => 14, 'ids' => ['agentId', 'sessionId']]]), new FixtureCase('a scope reading the id of a child is found', ['tests/Fixtures/ScopeRootIds'], [['fact' => 'scope', 'class' => 'Tests\Fixtures\ScopeRootIds\MessageHoldingScope', 'line' => 17, 'ids' => ['messageId']]]), new FixtureCase('no scope reads the id of a child', ['tests/Fixtures/ScopeRootIds'], [['fact' => 'scope', 'class' => 'Tests\Fixtures\ScopeRootIds\MessageHoldingScope', 'line' => 17, 'ids' => ['messageId']]]), new FixtureCase('core writes no domain model name (2)', ['tests/Fixtures/CoreDomainText', 'tests/Fixtures/CoreDomainModelNames'], []), new FixtureCase('a domain model name in a core name is found (2)', ['tests/Fixtures/CoreDomainText', 'tests/Fixtures/CoreDomainModelNames'], [])];
            }

            private const string FIXTURES = 'tests/Fixtures/CommandRelatedIds';

            private const string ADVICE = 'Drop an id the handler can read through another record, and give a child\'s id with its root\'s.';

            public function test_a_command_carrying_the_ids_of_two_related_models_is_found(): void
            {
                $found = self::faultsIn([base_path(self::FIXTURES)], [app_path(), ...DomainFileReader::domainCode()]);

                $expected = ['MessageAloneCommand: messageId without its root', 'SessionOfAgentCommand: agentId and sessionId'];

                $this->assertSame($expected, array_map(self::shortOf(...), $found));
            }

            public function test_no_command_carries_the_ids_of_two_related_models(): void
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];

                $this->assertNoResults(self::faultsIn($folders, $folders), self::ADVICE);
            }

            /**
             * @param  list<string>  $commandFolders
             * @param  list<string>  $modelFolders
             * @return list<string>
             */
            private static function faultsIn(array $commandFolders, array $modelFolders): array
            {
                $models = ModelIndex::in($modelFolders);
                $faults = [];

                foreach (ArchitectureTester::findingsInFolders(CommandIdScan::class, $commandFolders) as $facts) {
                    foreach ($facts as $fact) {
                        if ($fact['fact'] === 'command') {
                            array_push($faults, ...self::faultsOf($fact['class'], $fact['ids'], $models));
                        }
                    }
                }

                return $faults;
            }

            /**
             * @param  list<string>  $ids
             * @return list<string>
             */
            private static function faultsOf(string $command, array $ids, ModelIndex $models): array
            {
                $faults = [];

                $ids = array_values(array_filter($ids, static fn (string $id) => ! self::isProjectOfTarget($command, $id)));

                foreach ($ids as $id) {
                    if (self::isChildWithoutRoot($id, $ids, $models)) {
                        $faults[] = "{$command}: {$id} without its root";
                    }
                }

                foreach ($ids as $index => $first) {
                    foreach (array_slice($ids, $index + 1) as $second) {
                        $firstModel = $models->modelOf($first);
                        $secondModel = $models->modelOf($second);
                        $isRelated = self::areRoots($firstModel, $secondModel)
                            && (self::belongsTo($firstModel, $secondModel) || self::belongsTo($secondModel, $firstModel));

                        if ($isRelated) {
                            $faults[] = "{$command}: {$first} and {$second}";
                        }
                    }
                }

                return $faults;
            }

            /**
             * Whether the id names a model that is no root while no other id of the command names a root it belongs to.
             *
             * @param  list<string>  $ids
             */
            private static function isChildWithoutRoot(string $id, array $ids, ModelIndex $models): bool
            {
                if (! $models->namesChild($id)) {
                    return false;
                }

                $model = $models->modelOf($id);

                foreach ($ids as $other) {
                    $root = $models->modelOf($other);

                    $isRoot = $root !== '' && Reflector::matchesType($root, RootModel::class);

                    if ($isRoot && self::belongsTo($model, $root)) {
                        return false;
                    }
                }

                return true;
            }

            /**
             * Whether the id names the project a project target is checked in.
             */
            private static function isProjectOfTarget(string $command, string $id): bool
            {
                return $id === 'projectId' && Reflector::matchesType($command, ProjectTarget::class);
            }

            /**
             * Whether both are root models, and not the same one.
             */
            private static function areRoots(string $first, string $second): bool
            {
                return $first !== '' && $second !== '' && $first !== $second
                    && Reflector::matchesType($first, RootModel::class) && Reflector::matchesType($second, RootModel::class);
            }

            /**
             * Whether the model has a belongs-to relation that gives the other model.
             */
            private static function belongsTo(string $model, string $other): bool
            {
                $record = new $model();

                foreach (Reflector::of($model)->methods() as $method) {
                    if (self::isRelation($method) && $method->invokeOn($record)->getRelated()::class === $other) {
                        return true;
                    }
                }

                return false;
            }

            private static function isRelation(ReflectedMethod $method): bool
            {
                $type = $method->returnType();

                return $method->isPublicInstance()
                    && $method->requiredParameterCount() === 0
                    && $type->isDefined()
                    && $type->get()->isNamed()
                    && Reflector::matchesType($type->get()->name(), BelongsTo::class);
            }

            private static function shortOf(string $fault): string
            {
                return class_basename(Str::before($fault, ':')).':'.Str::after($fault, ':');
            }
        };
    }
}
