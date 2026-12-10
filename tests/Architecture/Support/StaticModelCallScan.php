<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The static calls and the new of a file on a named class, each with its line, the class it stands in and the class
 * and method it calls; a new calls the method "new".
 *
 * @phpstan-type StaticModelCall array{line: int, site: string, class: string, method: string}
 *
 * @extends ArchitectureValidator<StaticModelCall>
 */
final readonly class StaticModelCallScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'static-model-calls-1';
    }

    /**
     * @return list<StaticModelCall>
     */
    public function collect(ParsedFile $file): array
    {
        $calls = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\ClassLike::class) as $type) {
            $site = $type->namespacedName?->toString() ?? '';

            /** @var list<Expr\StaticCall|Expr\New_> $named */
            $named = NodeIndex::find($type->stmts, self::isNamedCall(...));

            foreach ($named as $call) {
                $calls[] = self::callOf($call, $site);
            }
        }

        return $calls;
    }

    private static function isNamedCall(Node $node): bool
    {
        $isStatic = $node instanceof Expr\StaticCall && $node->name instanceof Node\Identifier;
        $isNew = $node instanceof Expr\New_;

        return ($isStatic || $isNew) && $node->class instanceof Node\Name && ! $node->class->isSpecialClassName();
    }

    /**
     * @return StaticModelCall
     */
    private static function callOf(Expr\StaticCall|Expr\New_ $call, string $site): array
    {
        $method = $call instanceof Expr\StaticCall && $call->name instanceof Node\Identifier
            ? $call->name->toString()
            : 'new';
        $class = $call->class instanceof Node\Name ? $call->class->toString() : '';

        return ['line' => $call->getStartLine(), 'site' => $site, 'class' => $class, 'method' => $method];
    }

    // ----------[ Tests ]----------

    /**
     * A child row is made only by its parent: a child model's named constructor, and its new, are called only from the
     * child itself and from its parent's generated relation API. It fails on every other place.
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
                return [new FixtureCase('a child made by hand is found and one made through its parent is not', ['tests/Deprecated/Fixtures/ChildConstructors'], [['line' => 18, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\Note', 'method' => 'write'], ['line' => 21, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\NoteLine', 'method' => 'create'], ['line' => 22, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\NoteLine', 'method' => 'new'], ['line' => 24, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\NoteLine', 'method' => 'lengthOf']]), new FixtureCase('no code makes a child outside its parent', ['tests/Deprecated/Fixtures/ChildConstructors'], [['line' => 18, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\Note', 'method' => 'write'], ['line' => 21, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\NoteLine', 'method' => 'create'], ['line' => 22, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\NoteLine', 'method' => 'new'], ['line' => 24, 'site' => 'Tests\Fixtures\ChildConstructors\Commands\WriteNoteHandler', 'class' => 'Tests\Fixtures\ChildConstructors\Models\NoteLine', 'method' => 'lengthOf']])];
            }

            private const string FIXTURES = 'tests/Deprecated/Fixtures/ChildConstructors';

            /**
             * The folder the relation API generator writes into.
             */
            private const string GENERATED = '/Models/Concerns/Api/';

            private const string FIX = 'Make the child through its parent'."'".'s generated create method, such as '
                .'$session->createSessionTurn($request); a constructor that takes no parent fails '
                .'php tools/refactor relation-traits --apply until it does:';

            public function test_a_child_made_by_hand_is_found_and_one_made_through_its_parent_is_not(): void
            {
                $expected = [
                    self::FIXTURES.'/Commands/WriteNoteHandler.php:21 NoteLine::create',
                    self::FIXTURES.'/Commands/WriteNoteHandler.php:22 NoteLine::new',
                ];

                $this->assertSame($expected, self::findingsIn([base_path(self::FIXTURES)]));
            }

            public function test_no_code_makes_a_child_outside_its_parent(): void
            {
                $findings = self::findingsIn([app_path(), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($findings, self::FIX."\n".implode("\n", $findings));
            }

            /**
             * Every call that makes a child row outside the child and its parent's generated API, as "path:line Class::method".
             *
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function findingsIn(array $folders): array
            {
                $findings = [];

                foreach (ArchitectureTester::findingsInFolders(StaticModelCallScan::class, $folders) as $path => $calls) {
                    foreach ($calls as $call) {
                        if (self::makesChildOutsideParent($path, $call)) {
                            $findings[] = self::relativeOf($path).":{$call['line']} ".class_basename($call['class'])."::{$call['method']}";
                        }
                    }
                }

                sort($findings);

                return $findings;
            }

            /**
             * @param  StaticModelCall  $call
             */
            private static function makesChildOutsideParent(string $path, array $call): bool
            {
                $class = $call['class'];
                $isAllowedSite = $call['site'] === $class || str_contains($path, self::GENERATED);

                return ! $isAllowedSite && self::isChild($class) && self::makesRecord($class, $call['method']);
            }

            private static function isChild(string $class): bool
            {
                if (! Reflector::exists($class)) {
                    return false;
                }

                $model = Reflector::of($class);

                return $model->isSubclassOf(Model::class) && ! $model->isAbstract() && ! $model->implements(RootModel::class);
            }

            /**
             * Whether the call makes a row of the class: its new, or a static method of its own that makes one.
             */
            private static function makesRecord(string $class, string $method): bool
            {
                if ($method === 'new') {
                    return true;
                }

                if (! Reflector::of($class)->hasMethod($method)) {
                    return false;
                }

                $reflected = Reflector::of($class)->method($method);
                $isDeclaredInApp = ! str_starts_with($reflected->declaringClass()->name(), 'Illuminate\\');
                $lines = file($reflected->fileName()->getOrElse('')) ?: [];
                $following = array_slice($lines, $reflected->startLine());
                $length = array_find_key($following, self::closesMethod(...)) ?? count($following);
                $body = implode('', array_slice($following, 0, $length));

                return $reflected->isStatic() && $isDeclaredInApp && preg_match('/new (self|static)\b/', $body) === 1;
            }

            private static function relativeOf(string $path): string
            {
                $root = base_path().'/';

                return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
            }

            /**
             * Whether the line closes a method of the class: its brace alone, four spaces in, as Pint writes it.
             */
            private static function closesMethod(string $line): bool
            {
                return rtrim($line) === '    }';
            }
        };
    }
}
