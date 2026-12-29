<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Pages\Contracts\PageReader;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use App\Http\Support\RecordPageReader;
use Inertia\LiveProp;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\Node\UnionType;
use PhpParser\Node\UseItem;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Moves a live property's fixed record signals into its reader.
 */
final class PageReaderWriter extends RefactorTool
{
    #[Override]
    protected function steps(): array
    {
        return [$this->writeReaders(...), UnusedImportDropper::class];
    }

    /**
     * Updates live properties with a record adapter or a dedicated placed resolver.
     */
    private function writeReaders(CodebaseTree $tree): void
    {
        $adapters = self::adaptersByRequest($tree);

        foreach ($tree->files(['DataResolver', 'RecordReader']) as $file) {
            foreach ($file->nodesOf(Property::class) as $property) {
                if (! self::isLive($property)) {
                    continue;
                }

                foreach ($property->attrGroups as $group) {
                    foreach ($group->attrs as $attribute) {
                        $this->writeAttribute($tree, $file, $attribute, $adapters);
                    }
                }
            }
        }
    }

    /**
     * Gives the unambiguous record reader classes by the typed request they accept.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, string>
     */
    private static function adaptersByRequest(CodebaseTree $tree): array
    {
        $adapters = [];

        foreach ($tree->nodesOf(Class_::class, 'RecordPageReader') as [, $class]) {
            $parent = $class->extends;
            $reader = $class->namespacedName?->toString();
            $request = $class->getMethod('__construct')?->params[0]->type ?? null;

            if ($parent instanceof Name && CodebaseTree::resolvedNameOf($parent) === RecordPageReader::class
                && $reader !== null && $request instanceof Name && $class->isFinal()) {
                $adapters[CodebaseTree::resolvedNameOf($request)][] = $reader;
            }
        }

        $unique = array_filter($adapters, static fn (array $matches): bool => count($matches) === 1);

        return array_map(static fn (array $matches): string => $matches[0], $unique);
    }

    /**
     * Checks whether the property is an ordinary live value.
     */
    private static function isLive(Property $property): bool
    {
        $type = $property->type;

        return $type instanceof UnionType && count($type->types) === 2 && array_any(
            $type->types,
            static fn ($member): bool => $member instanceof Name
                && CodebaseTree::resolvedNameOf($member) === LiveProp::class,
        );
    }

    /**
     * Replaces the attribute when the reader can preserve its value and signals.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  Attribute  $attribute
     * @param  array<string, string>  $adapters
     * @return void
     */
    private function writeAttribute(CodebaseTree $tree, TreeFile $file, Attribute $attribute, array $adapters): void
    {
        $source = $attribute->args[0]->value ?? null;

        if (! $source instanceof ClassConstFetch || ! $source->class instanceof Name
            || ! $source->name instanceof Identifier || $source->name->toLowerString() !== 'class') {
            return;
        }

        $class = CodebaseTree::resolvedNameOf($source->class);

        switch (CodebaseTree::resolvedNameOf($attribute->name)) {
            case RecordReader::class:
                if (count($attribute->args) !== 1 || ! isset($adapters[$class])) {
                    return;
                }

                $attribute->name = self::importedName($file, DataResolver::class);
                $reader = self::importedName($file, $adapters[$class]);
                $attribute->args = [new Arg(new ClassConstFetch($reader, 'class'))];
                $file->markChanged();

                return;

            case DataResolver::class:
                $signalArgument = $attribute->args[1] ?? null;

                if (count($attribute->args) !== 2 || $signalArgument?->name?->toString() !== 'reloadSignals'
                    || ! $signalArgument->value instanceof Array_) {
                    return;
                }

                if ($this->writePlacedReader($tree, $class, $source->class, $signalArgument->value)) {
                    $attribute->args = [$attribute->args[0]];
                    $file->markChanged();
                } else {
                    $line = $attribute->getStartLine();
                    fwrite(STDERR, "by hand: {$file->path}:{$line} keeps {$class} as its resolver\n");
                }

                return;
        }
    }

    /**
     * Moves fixed, ordered signals from the sole call site of a placed resolver to its reader contract.
     */
    private function writePlacedReader(CodebaseTree $tree, string $class, Name $address, Array_ $signals): bool
    {
        $resolver = $tree->classDeclaration($class);
        $file = $tree->declaringFileOf($class);

        if (! $resolver instanceof Class_ || $file === null || ! self::isPlacedResolver($resolver)) {
            return false;
        }

        $events = self::eventGroups($signals);
        $read = $resolver->getMethod('resolve');
        $place = $resolver->getMethod('place');
        $doc = (string) $resolver->getDocComment()?->getText();

        if ($events === null || $events === [] || $read === null || $place === null
            || ! str_contains($doc, '@implements PageResolver<')
            || self::hasOtherUse($tree, $class, $address) || self::callsResolve($file)) {
            return false;
        }

        $resolver->implements = [self::importedName($file, PageReader::class)];
        $resolver->setDocComment(new Doc(str_replace('@implements PageResolver<', '@implements PageReader<', $doc)));
        $read->name = new Identifier('read');
        $place->flags = Modifiers::PRIVATE;
        $place->attrGroups = [];
        $place->setDocComment(new Doc('/** Gives the record that receives the page signals. */'));
        $resolver->stmts[] = self::signalMethod($file, $events);
        $file->markChanged();

        return true;
    }

    /**
     * Checks that the class supplies a value and a place and has a constructor without work.
     */
    private static function isPlacedResolver(Class_ $class): bool
    {
        $interfaces = array_map(CodebaseTree::resolvedNameOf(...), $class->implements);
        $methods = $class->getMethods();

        return $class->isFinal() && $class->extends === null
            && count($interfaces) === 2 && in_array(PageResolver::class, $interfaces, true)
            && in_array(PlacedResolver::class, $interfaces, true)
            && array_all($methods, self::keepsMethod(...))
            && ! array_any($class->stmts, static fn ($member): bool => $member instanceof TraitUse);
    }

    /**
     * Checks which methods the tool can carry over without altering their behavior.
     */
    private static function keepsMethod(ClassMethod $method): bool
    {
        $name = $method->name->toLowerString();

        return match ($name) {
            '__construct' => $method->stmts === [],
            'resolve', 'place' => $method->isPublic() && ! $method->isStatic() && $method->params === []
                && $method->returnType !== null && self::hasOnlyOverride($method),
            'read', 'reloadsignals' => false,
            default => $method->isPrivate(),
        };
    }

    /**
     * Checks that the tool can adjust the method's Override attribute without dropping other metadata.
     */
    private static function hasOnlyOverride(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (CodebaseTree::resolvedNameOf($attribute->name) !== Override::class) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Gives the ordered class names in a signal list, or no result for a list computed at runtime.
     *
     * @param  Array_  $signals
     * @return list<string>|null
     */
    private static function eventGroups(Array_ $signals): array|null
    {
        $events = [];

        foreach ($signals->items as $item) {
            $value = $item->value;

            if ($item->key !== null || $item->unpack || ! $value instanceof ClassConstFetch
                || ! $value->class instanceof Name || ! $value->name instanceof Identifier
                || $value->name->toLowerString() !== 'class') {
                return null;
            }

            if (in_array(strtolower($value->class->toString()), ['self', 'parent', 'static'], true)) {
                return null;
            }

            $events[] = CodebaseTree::resolvedNameOf($value->class);
        }

        return $events;
    }

    /**
     * Checks whether another name or string in the selected code refers to the resolver.
     */
    private static function hasOtherUse(CodebaseTree $tree, string $class, Name $address): bool
    {
        $short = ClassNameText::shortName($class);

        foreach ($tree->files($short) as $file) {
            foreach ($file->nodesOf(Name::class) as $name) {
                if ($name !== $address && ! $name->getAttribute('parent') instanceof UseItem
                    && CodebaseTree::resolvedNameOf($name) === $class) {
                    return true;
                }
            }

            foreach ($file->nodesOf(String_::class) as $text) {
                if (ltrim($text->value, '\\') === $class) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Checks whether the old method is referenced from the resolver itself.
     */
    private static function callsResolve(TreeFile $file): bool
    {
        foreach ($file->nodesOf(MethodCall::class) as $call) {
            if ($call->name instanceof Identifier && $call->name->toLowerString() === 'resolve') {
                return true;
            }
        }

        return array_any($file->nodesOf(String_::class), static fn (String_ $text): bool => $text->value === 'resolve');
    }

    /**
     * Gives a method that subscribes to the same groups on the same record.
     *
     * @param  TreeFile  $file
     * @param  list<string>  $events
     * @return ClassMethod
     */
    private static function signalMethod(TreeFile $file, array $events): ClassMethod
    {
        $place = new Variable('place');
        $signals = new Variable('signals');
        $readPlace = new MethodCall(new Variable('this'), 'place');
        $body = [new Expression(new Assign($place, $readPlace)), new Expression(new Assign($signals, new Array_()))];
        $resolver = self::importedName($file, DataResolver::class);

        foreach ($events as $event) {
            $eventName = self::importedName($file, $event);
            $group = new Arg(new ClassConstFetch($eventName, 'class'));
            $broadcast = new StaticCall(clone $resolver, 'broadcastNameAt', [$group, new Arg(clone $place)]);
            $entry = new ArrayItem($broadcast, new String_('broadcastName'));
            $append = new ArrayDimFetch(clone $signals);
            $body[] = new Expression(new Assign($append, new Array_([$entry])));
        }

        $body[] = new Return_(clone $signals);
        $override = self::importedName($file, Override::class);
        $attribute = new AttributeGroup([new Attribute($override)]);
        $method = new ClassMethod('reloadSignals', [
            'flags' => Modifiers::PUBLIC,
            'returnType' => new Identifier('array'),
            'stmts' => $body,
            'attrGroups' => [$attribute],
        ]);
        $method->setDocComment(new Doc("/**\n * {@inheritDoc}\n */"));

        return $method;
    }

    /**
     * Gives a short imported name when it is available.
     */
    private static function importedName(TreeFile $file, string $class): Name
    {
        $short = ClassNameText::shortName($class);
        $imported = $file->imports()[strtolower($short)] ?? $class;
        $resolved = new FullyQualified($class);

        if ($imported !== $class) {
            return $resolved;
        }

        if (! $file->sharesNamespaceWith($class)) {
            $file->import($class);
        }

        return new Name($short, ['resolvedName' => $resolved]);
    }

    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a dedicated placed resolver and a record adapter keep their original events',
                        new PageReaderWriter(),
                        [
                            'tests/Fixtures/RefactorTools/PageReaders/Lamp.php',
                            'tests/Fixtures/RefactorTools/PageReaders/LampPage.php',
                            'tests/Fixtures/RefactorTools/PageReaders/LampReader.php',
                            'tests/Fixtures/RefactorTools/PageReaders/LampResolver.php',
                            'tests/Fixtures/RefactorTools/PageReaders/SharedResolver.php',
                        ],
                    ),
                ];
            }
        };
    }
}
