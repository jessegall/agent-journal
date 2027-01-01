<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionChanges;

use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\CloningVisitor;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;
use PhpParser\NodeVisitorAbstract;

/**
 * Reads the classes of PHP files from their syntax trees, with every member that is not private.
 */
final class PhpSurfaceReader
{
    private readonly Parser $parser;

    private readonly Standard $printer;

    private readonly TypeText $types;

    public function __construct()
    {
        $this->parser = new ParserFactory()->createForNewestSupportedVersion();
        $this->printer = new Standard();
        $this->types = new TypeText();
    }

    /**
     * The classes the file declares, and every class name it uses.
     *
     * @return array{declarations: list<Declaration>, names: list<string>, extensionContracts: list<string>}
     */
    public function read(string $code, string $owner): array
    {
        $traverser = new NodeTraverser(new NameResolver());
        $statements = $traverser->traverse($this->parser->parse($code) ?? []);
        $finder = new NodeFinder();
        $declarations = [];

        foreach ($finder->findInstanceOf($statements, Stmt\ClassLike::class) as $class) {
            if ($class->namespacedName === null) {
                continue;
            }

            $declarations[] = $this->declarationOf($class, $owner, $this->importsOf($statements, $finder));
        }

        $names = array_map(
            static fn (Name $name): string => $name->toString(),
            $finder->findInstanceOf($statements, Name::class),
        );

        $contracts = [];

        foreach ($finder->findInstanceOf($statements, Node\Expr\MethodCall::class) as $call) {
            if (! $call->name instanceof Node\Identifier || $call->name->toString() !== 'implementing') {
                continue;
            }

            $receiver = $call->var;
            $argument = $call->args[0]->value ?? null;

            if ($receiver instanceof Node\Expr\MethodCall && $receiver->name instanceof Node\Identifier
                && $receiver->name->toString() === 'extensions' && $argument instanceof Node\Expr\ClassConstFetch
                && $argument->class instanceof Name) {
                $contracts[] = $argument->class->toString();
            }
        }

        return [
            'declarations' => $declarations,
            'names' => array_values(array_unique($names)),
            'extensionContracts' => array_values(array_unique($contracts)),
        ];
    }

    /**
     * The full name of each imported name, by the name the file uses.
     *
     * @param  array<Node>  $statements
     * @return array<string, string>
     */
    private function importsOf(array $statements, NodeFinder $finder): array
    {
        $imports = [];

        foreach ($finder->findInstanceOf($statements, Stmt\Use_::class) as $use) {
            foreach ($use->uses as $item) {
                $imports[$item->getAlias()->toString()] = $item->name->toString();
            }
        }

        foreach ($finder->findInstanceOf($statements, Stmt\GroupUse::class) as $group) {
            foreach ($group->uses as $item) {
                $imports[$item->getAlias()->toString()] = $group->prefix->toString().'\\'.$item->name->toString();
            }
        }

        return $imports;
    }

    /**
     * @param  Stmt\ClassLike  $class
     * @param  string  $owner
     * @param  array<string, string>  $imports
     * @return Declaration
     */
    private function declarationOf(Stmt\ClassLike $class, string $owner, array $imports): Declaration
    {
        $name = (string) $class->namespacedName?->toString();
        $namespace = (string) substr($name, 0, (int) strrpos($name, '\\'));
        $isFinal = $class instanceof Stmt\Class_ && $class->isFinal();
        $context = [$imports, $namespace];

        $members = [];

        foreach ($class->stmts as $statement) {
            foreach ($this->membersOf($statement, $class, $context) as $member) {
                $members[$member->name] = $member;
            }
        }

        $type = match (true) {
            $class instanceof Stmt\Interface_ => 'interface',
            $class instanceof Stmt\Trait_ => 'trait',
            $class instanceof Stmt\Enum_ => 'enum',
            default => 'class',
        };

        return new Declaration(
            $name,
            $type,
            $this->supertypesOf($class),
            $members,
            $owner,
            $isFinal,
            $this->reloadSignalsOf($class),
        );
    }

    /**
     * The events that refresh this contribution.
     *
     * @return list<string>
     */
    private function reloadSignalsOf(Stmt\ClassLike $class): array
    {
        $signals = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() !== 'App\\Engine\\Records\\Attributes\\ReloadSignal') {
                    continue;
                }

                foreach ($attribute->args as $argument) {
                    $value = $argument->value;

                    if ($value instanceof Node\Expr\ClassConstFetch && $value->class instanceof Name) {
                        $signals[] = $value->class->toString();
                    }
                }
            }
        }

        return $signals;
    }

    /**
     * @return list<string>
     */
    private function supertypesOf(Stmt\ClassLike $class): array
    {
        $names = [];

        if ($class instanceof Stmt\Class_) {
            $names = [...($class->extends === null ? [] : [$class->extends]), ...$class->implements];
        } elseif ($class instanceof Stmt\Interface_) {
            $names = $class->extends;
        } elseif ($class instanceof Stmt\Enum_) {
            $names = $class->implements;
        }

        foreach ($class->getTraitUses() as $use) {
            $names = [...$names, ...$use->traits];
        }

        return array_values(array_map(static fn (Name $name): string => $name->toString(), $names));
    }

    /**
     * @param  Stmt  $statement
     * @param  Stmt\ClassLike  $class
     * @param  array{array<string, string>, string}  $context
     * @return list<Member>
     */
    private function membersOf(Stmt $statement, Stmt\ClassLike $class, array $context): array
    {
        return match (true) {
            $statement instanceof Stmt\ClassMethod => $this->methodMembers($statement, $class, $context),
            $statement instanceof Stmt\Property => $this->propertyMembers($statement, $class, $context),
            $statement instanceof Stmt\ClassConst => $this->constantMembers($statement, $context),
            $statement instanceof Stmt\EnumCase => [$this->caseMember($statement)],
            default => [],
        };
    }

    /**
     * The method, and each property its constructor declares.
     *
     * @param  Stmt\ClassMethod  $method
     * @param  Stmt\ClassLike  $class
     * @param  array{array<string, string>, string}  $context
     * @return list<Member>
     */
    private function methodMembers(Stmt\ClassMethod $method, Stmt\ClassLike $class, array $context): array
    {
        $documented = $this->types->typesIn((string) $method->getDocComment()?->getText(), ...$context);
        $members = [];

        foreach ($method->params as $parameter) {
            if ($parameter->flags === 0 || $parameter->isPrivate()) {
                continue;
            }

            $name = '$'.$parameter->var->name;
            $type = $this->typeOf($parameter->type, $documented[$name] ?? null);
            $words = $this->wordsOf($parameter->isProtected() ? 'protected' : '', $parameter->isReadonly() ? 'readonly' : '');

            $members[] = new Member(
                $name,
                "{$words}{$type['full']} {$name}",
                "{$words}{$type['short']} {$name}",
                isProtected: $parameter->isProtected(),
                words: $words,
                type: $type['full'],
                isReadonly: $parameter->isReadonly(),
            );
        }

        if ($method->isPrivate()) {
            return $members;
        }

        $written = ['full' => [], 'short' => []];
        $parameters = [];

        foreach ($method->params as $parameter) {
            $name = '$'.$parameter->var->name;
            $type = $this->typeOf($parameter->type, $documented[$name] ?? null);
            $dots = ($parameter->byRef ? '&' : '').($parameter->variadic ? '...' : '');

            foreach (['full', 'short'] as $form) {
                $default = $parameter->default === null ? '' : ' = '.$this->expression($parameter->default, $form);

                $written[$form][] = trim("{$type[$form]} {$dots}{$name}{$default}");
            }

            $parameters[] = [
                'name' => "{$dots}{$name}",
                'type' => $type['full'],
                'default' => $parameter->default === null ? ($parameter->variadic ? '...' : '') : $this->expression($parameter->default, 'full'),
            ];
        }

        $returned = $this->typeOf($method->returnType, $documented['return'] ?? null);
        $words = $this->wordsOf($method->isProtected() ? 'protected' : '', $method->isStatic() ? 'static' : '');
        $name = $method->name->toString();
        $signatures = [];

        foreach (['full', 'short'] as $form) {
            $returns = $returned[$form] === '' ? '' : ": {$returned[$form]}";

            $signatures[$form] = "{$words}{$name}(".implode(', ', $written[$form]).")".$returns;
        }

        $members[] = new Member(
            $name,
            $signatures['full'],
            $signatures['short'],
            isDemanded: $class instanceof Stmt\Interface_ || $method->isAbstract(),
            isProtected: $method->isProtected(),
            isDocumented: $documented !== [],
            parameters: $parameters,
            words: "{$words}{$name}",
            type: $returned['full'],
            isMethod: true,
        );

        return $members;
    }

    /**
     * @param  Stmt\Property  $property
     * @param  Stmt\ClassLike  $class
     * @param  array{array<string, string>, string}  $context
     * @return list<Member>
     */
    private function propertyMembers(Stmt\Property $property, Stmt\ClassLike $class, array $context): array
    {
        if ($property->isPrivate()) {
            return [];
        }

        $documented = $this->types->typesIn((string) $property->getDocComment()?->getText(), ...$context);
        $type = $this->typeOf($property->type, $documented['var'] ?? null);
        $words = $this->wordsOf(
            $property->isProtected() ? 'protected' : '',
            $property->isStatic() ? 'static' : '',
            $property->isReadonly() ? 'readonly' : '',
        );

        $members = [];

        foreach ($property->props as $item) {
            $name = '$'.$item->name->toString();
            $members[] = new Member(
                $name,
                "{$words}{$type['full']} {$name}",
                "{$words}{$type['short']} {$name}",
                isDemanded: $class instanceof Stmt\Interface_ || (bool) ($property->flags & Stmt\Class_::MODIFIER_ABSTRACT),
                isProtected: $property->isProtected(),
                words: $words,
                type: $type['full'],
                isReadonly: $property->isReadonly(),
            );
        }

        return $members;
    }

    /**
     * @param  Stmt\ClassConst  $constants
     * @param  array{array<string, string>, string}  $context
     * @return list<Member>
     */
    private function constantMembers(Stmt\ClassConst $constants, array $context): array
    {
        if ($constants->isPrivate()) {
            return [];
        }

        $documented = $this->types->typesIn((string) $constants->getDocComment()?->getText(), ...$context);
        $type = $this->typeOf($constants->type, $documented['var'] ?? null);
        $words = $this->wordsOf($constants->isProtected() ? 'protected' : '', 'const');
        $members = [];

        foreach ($constants->consts as $constant) {
            $name = $constant->name->toString();
            $full = "{$words}{$type['full']} {$name} = ".$this->expression($constant->value, 'full');
            $short = "{$words}{$type['short']} {$name} = ".$this->expression($constant->value, 'short');

            $members[] = new Member($name, $full, $short, isProtected: $constants->isProtected());
        }

        return $members;
    }

    private function caseMember(Stmt\EnumCase $case): Member
    {
        $name = $case->name->toString();
        $value = $case->expr === null ? '' : ' = '.$this->expression($case->expr, 'short');

        return new Member($name, "case {$name}{$value}", "case {$name}{$value}");
    }

    private function wordsOf(string ...$words): string
    {
        $given = array_filter($words, static fn (string $word): bool => $word !== '');

        return $given === [] ? '' : implode(' ', $given).' ';
    }

    /**
     * The type as the doc comment gives it, or else as the code does.
     *
     * @param  Node|null  $native
     * @param  array{full: string, short: string}|null  $documented
     * @return array{full: string, short: string}
     */
    private function typeOf(Node|null $native, array|null $documented): array
    {
        $written = ['full' => $this->nativeType($native, 'full'), 'short' => $this->nativeType($native, 'short')];

        if ($documented === null || $documented['full'] === $written['full']) {
            return $written;
        }

        return $documented;
    }

    private function nativeType(Node|null $type, string $form): string
    {
        return match (true) {
            $type === null => '',
            $type instanceof Node\NullableType => '?'.$this->nativeType($type->type, $form),
            $type instanceof Node\UnionType => implode('|', array_map(fn (Node $one): string => $this->nativeType($one, $form), $type->types)),
            $type instanceof Node\IntersectionType => implode('&', array_map(fn (Node $one): string => $this->nativeType($one, $form), $type->types)),
            $type instanceof Name => $form === 'full' ? $type->toString() : $type->getLast(),
            default => $type->toString(),
        };
    }

    /**
     * An expression such as a default, with its class names written in full or short.
     */
    private function expression(Node\Expr $expression, string $form): string
    {
        $traverser = new NodeTraverser(new CloningVisitor(), new class($form === 'short') extends NodeVisitorAbstract
        {
            public function __construct(private readonly bool $isShort) {}

            public function enterNode(Node $node): Node|null
            {
                return $node instanceof Name && $this->isShort ? new Name($node->getLast()) : null;
            }
        });

        [$copy] = $traverser->traverse([$expression]);

        return $this->printer->prettyPrintExpr($copy);
    }
}
