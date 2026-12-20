<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use InvalidArgumentException;
use LogicException;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\UseItem;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeValueTypeReader;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Moves what a class says about itself in members with one fixed answer onto an attribute: every class below the type gets
 * the attribute with those answers and loses the members, and what an abstract class answers goes to the classes below it.
 * Run as php tools/refactor fact-attributes <Type> <Attribute> [<member>[:<parameter>]...] [--leave=<Interface>,...]
 * [--read=<member>:<property>,...] [--apply]. A member is a method or a $property with its default. One without a parameter
 * gives the next argument in its place, one with a parameter is named after it and left out when it answers false or an
 * empty list, and <member>:- only goes. A class that has the attribute already keeps its arguments in front. A list gives
 * each of its items, or stays whole when it has keys or a spread, __('key') gives the key, and Maker::of(self::class, 'value')
 * gives the value. --leave takes the interfaces off the class too. --read makes each call of a member a read of the
 * attribute, as Attribute::of(X::class)->property. With no member, the attribute takes the place of the type itself on each
 * class that names it. A class with one of the members that works its answer out is listed for a hand fix.
 */
final class FactAttributeWriter extends RefactorTool implements ArgumentReceiver
{
    /**
     * The parameter that stands for a method which only goes.
     */
    private const string DROPPED = '-';

    /**
     * @param  string  $type
     * @param  string  $attribute
     * @param  array<string, string|null>  $parameters  the parameter of each member's answer; null for the next in its place
     * @param  list<string>  $left  the interfaces the classes leave
     * @param  array<string, string>  $reads  the attribute's property each called member becomes
     */
    public function __construct(
        private readonly string $type,
        private readonly string $attribute,
        private readonly array $parameters = [],
        private readonly array $left = [],
        private readonly array $reads = [],
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $parameters = [];
        $left = [];
        $reads = [];

        if (count($arguments) < 2) {
            throw new InvalidArgumentException('Name the type and the attribute: fact-attributes <Type> <Attribute> <method>.');
        }

        [$type, $attribute] = $arguments;

        foreach (array_slice($arguments, 2) as $argument) {
            if (str_starts_with($argument, '--leave=')) {
                $left = explode(',', substr($argument, 8));

                continue;
            }

            if (str_starts_with($argument, '--read=')) {
                foreach (explode(',', substr($argument, 7)) as $read) {
                    [$member, $property] = explode(':', $read, 2);

                    $reads[$member] = $property;
                }

                continue;
            }

            [$method, $parameter] = [...explode(':', $argument, 2), null];

            $parameters[$method] = $parameter;
        }

        return new self($type, $attribute, $parameters, $left, $reads);
    }

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->rewriteReads(...), $this->writeAttributes(...), UnusedImportDropper::class];
    }

    /**
     * Makes each call of a member on the type or a class below it a read of the attribute's property.
     */
    private function rewriteReads(CodebaseTree $tree): void
    {
        if ($this->reads === []) {
            return;
        }

        $families = new TypeFamilyIndex($tree);
        $types = new TreeValueTypeReader($tree, $families);
        $mentions = array_map(static fn (string $member): string => "{$member}()", array_keys($this->reads));

        foreach ($tree->files($mentions) as $file) {
            $isCall = static fn (Node $node): bool => $node instanceof StaticCall || $node instanceof MethodCall;

            foreach ($file->find($isCall) as $call) {
                if (! $call instanceof StaticCall && ! $call instanceof MethodCall) {
                    continue;
                }

                $property = $call->name instanceof Identifier ? $this->reads[$call->name->toString()] ?? null : null;
                $receiver = $call instanceof StaticCall ? $call->class : $call->var;

                if ($property !== null && $this->isOfType($receiver, $families, $types)) {
                    $this->importAttribute($file);

                    $read = new StaticCall($this->attributeName(), 'of', [new Arg(self::subjectOf($receiver))]);

                    $file->replace($call, new PropertyFetch($read, $property));

                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Whether the class or the object a call is made on is the type or stands below it.
     */
    private function isOfType(Node $receiver, TypeFamilyIndex $families, TreeValueTypeReader $types): bool
    {
        $type = match (true) {
            $receiver instanceof Name => CodebaseTree::resolvedNameOf($receiver),
            $receiver instanceof Expr => $types->typeOf($receiver),
            default => null,
        };

        return $type !== null && ($type === $this->type || $families->isBelow($type, $this->type));
    }

    /**
     * What a read of the attribute is handed: the class as X::class where it is named, or else the object itself.
     */
    private static function subjectOf(Node $receiver): Expr
    {
        $named = $receiver instanceof New_ ? $receiver->class : $receiver;

        if ($named instanceof Name) {
            return new ClassConstFetch($named, 'class');
        }

        if ($named instanceof Expr) {
            return $named;
        }

        throw new LogicException('The call stands on no class and no value.');
    }

    /**
     * Writes the attribute on every class below the type that has an answer for it, or that names the type; the abstract
     * classes above them lose the method last, once each class took what it inherits.
     */
    private function writeAttributes(CodebaseTree $tree): void
    {
        $families = new TypeFamilyIndex($tree);

        $mentions = $this->parameters === []
            ? [ClassNameText::shortName($this->type)]
            : array_map(self::declarationOf(...), array_keys($this->parameters));

        $abstract = [];

        foreach ($tree->files($mentions) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $name = $class->namespacedName?->toString();

                if ($name === null || ! $families->isBelow($name, $this->type)) {
                    continue;
                }

                if ($class->isAbstract() && $this->parameters !== []) {
                    $abstract[] = [$file, $class];
                } else {
                    $this->writeAttributeOf($tree, $file, $class);
                }
            }
        }

        foreach ($abstract as [$file, $class]) {
            $this->removeFacts($file, $class);
        }
    }

    /**
     * Takes the members with a fixed answer, and the attribute itself, off the abstract class.
     */
    private function removeFacts(TreeFile $file, Class_ $class): void
    {
        $members = array_filter($this->membersOf($class), static fn (ClassMethod|Property $member): bool => self::factOf($member) !== null);

        if ($members !== []) {
            $class->attrGroups = $this->groupsWithoutAttribute($class);
            $class->stmts = array_values(array_filter($class->stmts, static fn (Stmt $member): bool => ! in_array($member, $members, true)));

            $file->markChanged();
        }
    }

    /**
     * How a file writes the member where a class declares it.
     */
    private static function declarationOf(string $member): string
    {
        if (str_starts_with($member, '$')) {
            return "{$member} =";
        }

        return "function {$member}(";
    }

    /**
     * Moves the answers of the class onto the attribute, or lists the class when one is worked out.
     */
    private function writeAttributeOf(CodebaseTree $tree, TreeFile $file, Class_ $class): void
    {
        $declared = $this->membersOf($class);
        $members = $declared === [] ? [] : $this->factsOf($tree, $class);

        foreach ($members as $name => $member) {
            if (self::factOf($member) === null) {
                fwrite(STDERR, "by hand: {$file->path}:{$member->getStartLine()}: {$class->name} works out {$name}\n");

                return;
            }
        }

        if ($members === [] && ! $this->isMarked($class)) {
            return;
        }

        $attribute = $this->attributeOf($file, $members, $this->attributeAbove($tree, $class));

        $class->attrGroups = [...$this->groupsWithoutAttribute($class), new AttributeGroup([$attribute])];
        $class->stmts = array_values(array_filter($class->stmts, static fn (Stmt $member): bool => ! in_array($member, $declared, true)));

        $left = $this->isMarked($class) ? [...$this->left, $this->type] : $this->left;

        $implements = array_filter(
            $class->implements,
            static fn (Name $interface): bool => ! in_array(CodebaseTree::resolvedNameOf($interface), $left, true),
        );

        $class->implements = array_values($implements);

        $file->markChanged();
    }

    /**
     * Whether it is marked.
     */
    private function isMarked(Class_ $class): bool
    {
        return $this->parameters === [] && $this->namesType($class);
    }

    /**
     * The members of the class that give the attribute its values, by their names; abstract methods are left out.
     *
     * @param  Class_  $class
     * @return array<string, ClassMethod|Property>
     */
    private function membersOf(Class_ $class): array
    {
        $members = [];

        foreach (array_keys($this->parameters) as $name) {
            $member = str_starts_with($name, '$') ? $class->getProperty(substr($name, 1)) : $class->getMethod($name);

            if ($member !== null && ! $member->isAbstract()) {
                $members[$name] = $member;
            }
        }

        return $members;
    }

    /**
     * The members that answer for the class, its own and else those of the classes above it, in the order of the parameters.
     *
     * @param  CodebaseTree  $tree
     * @param  Class_  $class
     * @return array<string, ClassMethod|Property>
     */
    private function factsOf(CodebaseTree $tree, Class_ $class): array
    {
        $found = $this->membersOf($class);

        foreach (self::parentOf($tree, $class) as $parent) {
            $found += $this->factsOf($tree, $parent);
        }

        $ordered = [];

        foreach (array_keys($this->parameters) as $name) {
            if (isset($found[$name])) {
                $ordered[$name] = $found[$name];
            }
        }

        return $ordered;
    }

    /**
     * The attribute as the class or the nearest class above it has it already; null for one without.
     */
    private function attributeAbove(CodebaseTree $tree, Class_ $class): Attribute|null
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (CodebaseTree::resolvedNameOf($attribute->name) === $this->attribute) {
                    return $attribute;
                }
            }
        }

        foreach (self::parentOf($tree, $class) as $parent) {
            return $this->attributeAbove($tree, $parent);
        }

        return null;
    }

    /**
     * The class it extends, when the project declares it.
     *
     * @param  CodebaseTree  $tree
     * @param  Class_  $class
     * @return list<Class_>
     */
    private static function parentOf(CodebaseTree $tree, Class_ $class): array
    {
        $parent = $class->extends === null ? null : $tree->classDeclaration(CodebaseTree::resolvedNameOf($class->extends));

        if ($parent instanceof Class_) {
            return [$parent];
        }

        return [];
    }

    /**
     * The attribute groups of the class without the attribute itself.
     *
     * @param  Class_  $class
     * @return list<AttributeGroup>
     */
    private function groupsWithoutAttribute(Class_ $class): array
    {
        $attrGroups = array_filter($class->attrGroups, fn (AttributeGroup $group): bool => ! array_any(
            $group->attrs,
            fn (Attribute $attribute): bool => CodebaseTree::resolvedNameOf($attribute->name) === $this->attribute,
        ));

        return array_values($attrGroups);
    }

    /**
     * Whether the class itself names the type among its interfaces.
     */
    private function namesType(Class_ $class): bool
    {
        return array_any($class->implements, fn (Name $interface): bool => CodebaseTree::resolvedNameOf($interface) === $this->type);
    }

    /**
     * The attribute with the answers of the members, those in their place first.
     *
     * @param  TreeFile  $file
     * @param  array<string, ClassMethod|Property>  $members
     * @param  Attribute|null  $present  the attribute the class has already, whose arguments come first
     * @return Attribute
     */
    private function attributeOf(TreeFile $file, array $members, Attribute|null $present = null): Attribute
    {
        $this->importAttribute($file);

        $placed = array_map(static fn (Arg $argument): Arg => new Arg(self::writtenIn($file, $argument->value)), $present->args ?? []);
        $named = [];

        foreach ($members as $name => $member) {
            $fact = self::writtenIn($file, self::factOf($member));
            $parameter = $this->parameters[$name];

            if ($parameter === null) {
                $placed = [...$placed, ...self::argumentsOf($fact)];
            } elseif ($parameter !== self::DROPPED && ! self::saysNothing($fact)) {
                $named[] = new Arg($fact, name: new Identifier($parameter));
            }
        }

        return new Attribute($this->attributeName(), [...$placed, ...$named]);
    }

    /**
     * The attribute by its short name.
     */
    private function attributeName(): Name
    {
        return new Name(ClassNameText::shortName($this->attribute), [
            'resolvedName' => new FullyQualified($this->attribute),
        ]);
    }

    /**
     * The answer as the file writes it: one another file gives is copied, with the classes it names imported here.
     */
    private static function writtenIn(TreeFile $file, Expr $fact): Expr
    {
        if (! self::standsIn($file, $fact)) {
            $fact = self::copyOf($fact);
        }

        $names = TreeFile::findInstancesIn($fact, Name::class, static fn (Name $name): bool => ! in_array($name->toString(), ['self', 'static', 'true', 'false'], true));

        foreach ($names as $name) {
            $class = CodebaseTree::resolvedNameOf($name);

            if (str_contains($class, '\\') && ! $file->sharesNamespaceWith($class)) {
                $file->import($class);
            }
        }

        return $fact;
    }

    /**
     * Whether the node stands in the file.
     */
    private static function standsIn(TreeFile $file, Node $node): bool
    {
        $top = $node;

        while ($top->getAttribute('parent') instanceof Node) {
            $top = $top->getAttribute('parent');
        }

        return $top === $file->namespaceNode();
    }

    /**
     * The same expression as a new node without a place in a file.
     */
    private static function copyOf(Expr $fact): Expr
    {
        $copier = new NodeTraverser(new class extends NodeVisitorAbstract
        {
            #[Override]
            public function enterNode(Node $node): Node
            {
                $copy = clone $node;

                $copy->setAttributes(array_intersect_key($node->getAttributes(), ['resolvedName' => true]));

                return $copy;
            }
        });

        $copy = $copier->traverse([$fact])[0];

        if ($copy instanceof Expr) {
            return $copy;
        }

        return $fact;
    }

    /**
     * Imports the attribute, in the place of the type when both have one short name.
     */
    private function importAttribute(TreeFile $file): void
    {
        foreach ($file->nodesOf(UseItem::class) as $item) {
            $isReplaced = $item->name->toString() === $this->type
                && ClassNameText::shortName($this->type) === ClassNameText::shortName($this->attribute);

            if ($isReplaced) {
                $item->name = new Name($this->attribute);
            }
        }

        $file->import($this->attribute);
    }

    /**
     * What the member always answers; null when it works it out.
     */
    private static function factOf(ClassMethod|Property $member): Expr|null
    {
        if ($member instanceof Property) {
            return $member->props[0]->default;
        }

        $return = $member->stmts[0] ?? null;

        if (count($member->stmts ?? []) !== 1 || ! $return instanceof Return_ || $return->expr === null) {
            return null;
        }

        $fact = $return->expr;

        if ($fact instanceof FuncCall && $fact->name instanceof Name && $fact->name->toString() === '__' && count($fact->args) === 1) {
            $fact = $fact->args[0] instanceof Arg ? $fact->args[0]->value : $fact;
        }

        if ($fact instanceof StaticCall) {
            $fact = self::namedForItself($fact);
        }

        if (self::isFixed($fact)) {
            return $fact;
        }

        return null;
    }

    /**
     * The one value a call makes something of for the class itself, as in PageComponentData::ofPage(self::class, 'reader');
     * the call as it is when it takes anything else.
     */
    private static function namedForItself(StaticCall $call): Expr
    {
        [$owner, $value] = [...$call->args, null, null];

        if (count($call->args) !== 2 || ! $owner instanceof Arg || ! $value instanceof Arg) {
            return $call;
        }

        $isOfItself = $owner->value instanceof ClassConstFetch
            && $owner->value->class instanceof Name
            && $owner->value->class->toString() === 'self';

        if ($isOfItself) {
            return $value->value;
        }

        return $call;
    }

    /**
     * Whether the value is written out: a text, a number, a constant, a class name, the name or value of an enum case, or a
     * list of those, its keys texts.
     */
    private static function isFixed(Expr $value): bool
    {
        if ($value instanceof Array_) {
            return array_all($value->items, static fn (ArrayItem $item): bool => self::isFixed($item->value)
                && ($item->key === null || self::isFixed($item->key)));
        }

        $isOfCase = $value instanceof PropertyFetch && $value->var instanceof ClassConstFetch;

        return $isOfCase || $value instanceof Scalar || $value instanceof ConstFetch || $value instanceof ClassConstFetch;
    }

    /**
     * One argument for the answer, or one for each item of a plain list.
     *
     * @param  Expr  $fact
     * @return list<Arg>
     */
    private static function argumentsOf(Expr $fact): array
    {
        if (! $fact instanceof Array_ || array_any($fact->items, static fn (ArrayItem $item): bool => $item->key !== null || $item->unpack)) {
            return [new Arg($fact)];
        }

        return array_map(static fn (ArrayItem $item): Arg => new Arg($item->value), array_values($fact->items));
    }

    /**
     * Whether the answer is false or an empty list, which the attribute says by leaving it out.
     */
    private static function saysNothing(Expr|null $fact = null): bool
    {
        if ($fact instanceof Array_) {
            return $fact->items === [];
        }

        return $fact instanceof ConstFetch && $fact->name->toLowerString() === 'false';
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a menu, a card with a switch, and one that works its answer out.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $tool = new FactAttributeWriter(
                    'Tests\Fixtures\RefactorTools\FactAttributes\LampPart',
                    'Tests\Fixtures\RefactorTools\FactAttributes\Part',
                    [
                        'title' => null,
                        'places' => null,
                        'isLoose' => 'isLoose',
                    ],
                    ['Tests\Fixtures\RefactorTools\FactAttributes\LampPart'],
                );

                return [
                    new ToolFixtureCase(
                        'fixed answers move onto the attribute and their methods go; a worked-out answer is left',
                        $tool,
                        [
                            'tests/Fixtures/RefactorTools/FactAttributes/LampPart.php',
                            'tests/Fixtures/RefactorTools/FactAttributes/Part.php',
                            'tests/Fixtures/RefactorTools/FactAttributes/Shade.php',
                            'tests/Fixtures/RefactorTools/FactAttributes/Socket.php',
                            'tests/Fixtures/RefactorTools/FactAttributes/Bulb.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a list with keys or a spread stays whole on its named argument, and an empty one is left out',
                        new FactAttributeWriter(
                            'Tests\Fixtures\RefactorTools\FactAttributes\LampShelf',
                            'Tests\Fixtures\RefactorTools\FactAttributes\Stock',
                            [
                                'bulbs' => 'bulbs',
                                'shades' => 'shades',
                                'sockets' => 'sockets',
                            ],
                        ),
                        [
                            'tests/Fixtures/RefactorTools/FactAttributes/LampShelf.php',
                            'tests/Fixtures/RefactorTools/FactAttributes/Stock.php',
                            'tests/Fixtures/RefactorTools/FactAttributes/TopShelf.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a marker interface becomes the attribute of its name on each class that names it',
                        new FactAttributeWriter(
                            'Tests\Fixtures\RefactorTools\FactAttributes\Contracts\Fragile',
                            'Tests\Fixtures\RefactorTools\FactAttributes\Marks\Fragile',
                        ),
                        ['tests/Fixtures/RefactorTools/FactAttributes/GlassLamp.php'],
                    ),
                    new ToolFixtureCase(
                        'a property with a default gives the attribute its value',
                        new FactAttributeWriter(
                            'Tests\Fixtures\RefactorTools\FactAttributes\Lamp',
                            'Tests\Fixtures\RefactorTools\FactAttributes\Marks\Label',
                            ['$label' => null],
                        ),
                        ['tests/Fixtures/RefactorTools/FactAttributes/TableLamp.php'],
                    ),
                    new ToolFixtureCase(
                        'an abstract class gives its answer and its attribute to the classes below it, and each call reads the attribute',
                        new FactAttributeWriter(
                            'Tests\Fixtures\RefactorTools\FactAttributes\Wire',
                            'Tests\Fixtures\RefactorTools\FactAttributes\Marks\WireFact',
                            [
                                'colour' => null,
                                'length' => null,
                            ],
                            [],
                            [
                                'colour' => 'colour',
                                'length' => 'length',
                            ],
                        ),
                        [
                            'tests/Fixtures/RefactorTools/FactAttributes/Wire.php',
                            'tests/Fixtures/RefactorTools/FactAttributes/RubberWire.php',
                            'tests/Fixtures/RefactorTools/FactAttributes/RedWire.php',
                            'tests/Fixtures/RefactorTools/FactAttributes/WireRack.php',
                        ],
                    ),
                ];
            }
        };
    }
}
