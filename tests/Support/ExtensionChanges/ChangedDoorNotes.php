<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionChanges;

use Illuminate\Filesystem\Filesystem;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;

/**
 * Which changed doors of the newest list an extension's files use.
 */
final class ChangedDoorNotes
{
    /**
     * One line for each changed door a file names, with the line of the list; none without a list.
     *
     * @param  list<string>  $files
     * @return list<string>
     */
    public static function of(string $journal, array $files): array
    {
        $filesystem = new Filesystem();
        $lists = $filesystem->glob("{$journal}/".ChangeList::FOLDER.'/*.md');

        if ($lists === []) {
            return [];
        }

        natsort($lists);

        $list = (string) end($lists);
        $doors = ChangeList::changedDoors($filesystem->get($list));
        $shown = substr($list, strlen("{$journal}/"));
        $notes = [];

        foreach ($files as $file) {
            $used = self::usedIn($file, $filesystem->get($file));

            foreach ($doors as $door => $line) {
                $use = $used($door);

                if ($use === true) {
                    $notes[$door] ??= "{$door} changed, see {$shown}:{$line} (used in {$file})";
                } elseif (is_int($use)) {
                    $notes[$door] ??= "{$door} changed, see {$shown}:{$line} (maybe used in {$file}:{$use})";
                }
            }
        }

        return array_values($notes);
    }

    /**
     * Whether the file uses a door: it names the class, and the member when the door is one.
     *
     * @return \Closure(string): (bool|int)
     */
    private static function usedIn(string $file, string $code): \Closure
    {
        if (! str_ends_with($file, '.php')) {
            return static fn (string $door): bool => str_starts_with($door, '@')
                && str_contains($code, explode('::', $door)[0]);
        }

        $statements = new ParserFactory()->createForNewestSupportedVersion()->parse($code) ?? [];
        $statements = new NodeTraverser(new NameResolver())->traverse($statements);
        $finder = new NodeFinder();
        $names = [];
        $members = [];

        foreach ($finder->findInstanceOf($statements, Name::class) as $name) {
            $names[$name->toString()] = true;
        }

        foreach ($finder->findInstanceOf($statements, Identifier::class) as $identifier) {
            $members[$identifier->toString()] = true;
        }

        $visitor = new class extends NodeVisitorAbstract
        {
            /**
             * @var list<array<string, string>>
             */
            private array $properties = [];

            /**
             * @var list<array<string, string>>
             */
            private array $parameters = [];

            /**
             * @var list<array{method: string, type: string, line: int}>
             */
            public array $calls = [];

            public function enterNode(Node $node): null
            {
                if ($node instanceof ClassLike) {
                    $properties = [];

                    foreach ($node->getProperties() as $property) {
                        if ($property->type instanceof Name) {
                            foreach ($property->props as $prop) {
                                $properties[$prop->name->toString()] = $property->type->toString();
                            }
                        }
                    }

                    $constructor = $node->getMethod('__construct');

                    foreach ($constructor?->params ?? [] as $param) {
                        if ($param->flags !== 0 && $param->type instanceof Name && is_string($param->var->name)) {
                            $properties[$param->var->name] = $param->type->toString();
                        }
                    }

                    $this->properties[] = $properties;
                }

                if ($node instanceof FunctionLike) {
                    $parameters = [];

                    foreach ($node->getParams() as $param) {
                        if ($param->type instanceof Name && is_string($param->var->name)) {
                            $parameters[$param->var->name] = $param->type->toString();
                        }
                    }

                    $this->parameters[] = $parameters;
                }

                if ($node instanceof MethodCall && $node->name instanceof Identifier) {
                    $type = '';
                    $receiver = $node->var;

                    if ($receiver instanceof Variable && is_string($receiver->name)) {
                        $type = end($this->parameters)[$receiver->name] ?? '';
                    } elseif ($receiver instanceof PropertyFetch && $receiver->var instanceof Variable
                        && $receiver->var->name === 'this' && $receiver->name instanceof Identifier) {
                        $type = end($this->properties)[$receiver->name->toString()] ?? '';
                    }

                    $this->calls[] = ['method' => $node->name->toString(), 'type' => $type, 'line' => $node->getStartLine()];
                }

                if (($node instanceof StaticCall || $node instanceof ClassConstFetch)
                    && $node->class instanceof Name && $node->name instanceof Identifier) {
                    $this->calls[] = [
                        'method' => $node->name->toString(),
                        'type' => $node->class->toString(),
                        'line' => $node->getStartLine(),
                    ];
                }

                return null;
            }

            public function leaveNode(Node $node): null
            {
                if ($node instanceof FunctionLike) {
                    array_pop($this->parameters);
                }

                if ($node instanceof ClassLike) {
                    array_pop($this->properties);
                }

                return null;
            }
        };
        new NodeTraverser($visitor)->traverse($statements);
        $calls = $visitor->calls;

        return static function (string $door) use ($names, $members, $calls): bool|int {
            [$class, $member] = array_pad(explode('::', $door, 2), 2, '');

            if ($member === '' || $member === '__construct' || str_starts_with($member, '$')) {
                return isset($names[$class])
                    && ($member === '' || $member === '__construct' || isset($members[ltrim($member, '$')]));
            }

            $maybe = false;

            foreach ($calls as $call) {
                if ($call['method'] !== $member) {
                    continue;
                }

                if ($call['type'] === $class) {
                    return true;
                }

                if ($call['type'] === '' && isset($names[$class])) {
                    $maybe = $call['line'];
                }
            }

            return $maybe;
        };
    }
}
