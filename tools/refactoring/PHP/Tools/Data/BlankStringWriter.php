<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use PhpParser\Node\PropertyItem;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Trait_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\BlankString;
use Tests\Architecture\Support\BlankStringPlace;
use Tests\Architecture\Support\BlankStringReader;
use Tests\Architecture\Support\CallTargetReader;
use Tests\Architecture\Validators\CodeStyle\OptionParameterValidator;
use Tools\Refactoring\PHP\Support\ArgumentChange;
use Tools\Refactoring\PHP\Support\ArgumentEdit;
use Tools\Refactoring\PHP\Support\BlankDefault;
use Tools\Refactoring\PHP\Support\BlankDefaultReadFinder;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Exceptions\BlankDefaultLeft;
use Tools\Refactoring\PHP\Support\NodeReplacement;
use Tools\Refactoring\PHP\Support\ParameterTagLine;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes what BlankStringValidator finds where the fix is mechanical. A text parameter of a method, or a private
 * promoted property, that defaults to a blank string becomes an Option defaulting to new None(), with an @param
 * Option<string> line: its comparisons with a blank string ask the Option, Option::fromValue of it with a blank string
 * is the Option itself, the reads such a comparison guards take the text out with get(), and at every call a blank
 * argument is left out and a text that always has something in it goes into new Some(). It does so only where every
 * read and every call is followed, and moves no parameter. implode or join with blank glue loses the glue. Every blank
 * string it leaves where the rule judges is printed as "by hand: <file>:<line>: <reason>". It reads the calls of the
 * whole tree, so run it without --in. Takes no arguments.
 */
final class BlankStringWriter extends RefactorTool
{
    /**
     * The words of the files that can hold a blank string.
     */
    private const array MENTIONS = [
        "''",
        '""',
    ];

    /**
     * The type of a text parameter.
     */
    private const string TEXT_TYPE = 'string';

    /**
     * The type the @param line of a converted text gives.
     */
    private const string OPTION_TYPE = 'Option<string>';

    /**
     * The words that name a constructor, a parent and the class itself in a static call.
     */
    private const array SPECIAL_CLASSES = [
        'self',
        'static',
        'parent',
    ];

    /**
     * What a person does with a blank string the tool leaves, by the place it stands in.
     */
    private const array REASONS = [
        'parameter default' => 'a parameter that is no plain string of a method of a named class: make it an Option by hand',
        'property default' => 'a property default: make the property an Option, set where the object is made',
        'constant' => 'a constant holds a blank string: give the place that reads it an Option',
        'enum case' => 'an enum case of a blank string: give the case a value that says what it means',
        'assignment' => 'a blank string assigned: assign an Option, or leave the value out',
        'array item' => 'a blank string in an array: leave the key out, or give an Option',
        'array key' => 'a blank array key: key it by a name',
        'comparison' => 'compared with a blank string where the value is no Option yet',
        'implode glue' => 'the glue of a join the tool could not drop',
        'argument' => 'a blank string passed on: pass an Option, or leave the argument out',
        'fallback' => 'a blank string as a fallback: keep the Option up to the place that shows it',
        'concatenation' => 'a blank string joined to a text: leave it out',
        'return' => 'a blank string returned: return an Option',
        'other' => 'a blank string: say what is missing with an Option',
    ];

    /**
     * What is left for a text built up from a blank string.
     */
    private const string ACCUMULATOR_REASON = 'a text built up from a blank string: collect the pieces and join them';

    /**
     * The project's types and what each stands below, built once per run.
     */
    private TypeFamilyIndex $types;

    /**
     * Every call of a method with a blank default that the tool follows, with the file it is in, by the method.
     *
     * @var array<string, list<array{TreeFile, New_|StaticCall|MethodCall}>>
     */
    private array $calls = [];

    /**
     * Why a method with a blank default has calls the tool cannot follow, by the method.
     *
     * @var array<string, string>
     */
    private array $untiedCalls = [];

    /**
     * Why each blank default the tool leaves was left, by the object id of its literal.
     *
     * @var array<int, string>
     */
    private array $reasons = [];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeOptions(...),
            $this->dropJoinGlue(...),
            $this->listHandFixes(...),
        ];
    }

    /**
     * Makes every text with a blank default an Option where its reads and calls allow it, the last parameter of a
     * method first, so a call's arguments are left out from its end.
     */
    private function writeOptions(CodebaseTree $tree): void
    {
        $this->types = new TypeFamilyIndex($tree);
        $this->reasons = [];

        $defaults = $this->blankDefaultsIn($tree);

        $this->readCalls($tree, $defaults);

        foreach ($defaults as $default) {
            $this->writeOption($tree, $default);
        }
    }

    /**
     * Every text parameter with a blank default in the code the rule judges, the ones placed last first.
     *
     * @param  CodebaseTree  $tree
     * @return list<BlankDefault>
     */
    private function blankDefaultsIn(CodebaseTree $tree): array
    {
        $defaults = [];

        foreach ($tree->files(self::MENTIONS) as $file) {
            if (BlankStringReader::isJudged($file->path, $tree->root())) {
                array_push($defaults, ...self::blankDefaultsOf($file));
            }
        }

        usort($defaults, self::comparePositions(...));

        return $defaults;
    }

    /**
     * Orders two blank defaults by their place in their method's list, the later one first.
     */
    private static function comparePositions(BlankDefault $first, BlankDefault $second): int
    {
        return $second->position <=> $first->position;
    }

    /**
     * Every text parameter with a blank default of a method of a named class in the file.
     *
     * @param  TreeFile  $file
     * @return list<BlankDefault>
     */
    private static function blankDefaultsOf(TreeFile $file): array
    {
        $defaults = [];

        foreach ($file->nodesOf(ClassLike::class) as $class) {
            $className = $class->namespacedName?->toString();

            if ($className === null) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                foreach ($method->params as $position => $parameter) {
                    if (self::isBlankText($parameter)) {
                        $defaults[] = new BlankDefault($file, $class, $className, $method, $parameter, $position);
                    }
                }
            }
        }

        return $defaults;
    }

    /**
     * Whether the parameter is a plain string, given by value, that defaults to a blank string.
     */
    private static function isBlankText(Param $parameter): bool
    {
        $isText = $parameter->type instanceof Identifier && $parameter->type->toLowerString() === self::TEXT_TYPE;
        $isPlain = $parameter->var instanceof Variable && is_string($parameter->var->name) && ! $parameter->variadic && ! $parameter->byRef;

        return $isText && $isPlain && $parameter->default instanceof String_ && BlankStringReader::isBlank($parameter->default);
    }

    /**
     * Reads every call of the methods with blank defaults: those the tool follows, and the reason a method has calls it
     * cannot follow, read from the files that write the methods' words.
     *
     * @param  CodebaseTree  $tree
     * @param  list<BlankDefault>  $defaults
     */
    private function readCalls(CodebaseTree $tree, array $defaults): void
    {
        $this->calls = [];
        $this->untiedCalls = [];

        $targets = [];
        $byWord = [];

        foreach ($defaults as $default) {
            $targets[$default->target()] = true;

            $byWord[strtolower($default->word())][] = $default;
        }

        $wordList = array_map(static fn (BlankDefault $default): string => $default->word(), $defaults);
        $words = array_values(array_unique($wordList));

        foreach ($words === [] ? [] : $tree->files($words) as $file) {
            $tied = $this->readTiedCalls($file, $targets);

            foreach ($file->find(self::isCallSite(...)) as $site) {
                if (! isset($tied[spl_object_id($site)])) {
                    $this->noteUntiedCall($file, $site, $targets, $byWord);
                }
            }
        }
    }

    /**
     * Keeps the calls of the file that name a method with a blank default, and gives back every call the file's classes
     * tie to a method, by object id. A call in a trait is tied to no method, as $this there is the class that uses it.
     *
     * @param  TreeFile  $file
     * @param  array<string, true>  $targets
     * @return array<int, true>
     */
    private function readTiedCalls(TreeFile $file, array $targets): array
    {
        $tied = [];

        foreach ($file->nodesOf(ClassLike::class) as $class) {
            if ($class instanceof Trait_) {
                continue;
            }

            foreach (CallTargetReader::callsIn($class) as [$target, $call]) {
                if (self::classOf($call) !== $class) {
                    continue;
                }

                $tied[spl_object_id($call)] = true;

                if (isset($targets[$target])) {
                    $this->calls[$target][] = [
                        $file,
                        $call,
                    ];
                }
            }
        }

        return $tied;
    }

    /**
     * Whether the node may call a method, or name one as a callable.
     */
    private static function isCallSite(Node $node): bool
    {
        $isCall = $node instanceof New_ || $node instanceof StaticCall || $node instanceof MethodCall || $node instanceof NullsafeMethodCall;
        $isCallablePair = $node instanceof Array_ && self::isPair($node);

        return $isCall || $isCallablePair || ($node instanceof String_ && str_contains($node->value, '::'));
    }

    /**
     * Whether the array holds two items without keys, as a callable of an object or class and a method name does.
     */
    private static function isPair(Array_ $array): bool
    {
        $items = $array->items;

        return count($items) === 2 && $items[0]?->key === null && $items[1]?->key === null;
    }

    /**
     * Notes a call the classes did not tie to a method against each method with a blank default it may reach.
     *
     * @param  TreeFile  $file
     * @param  Node  $site
     * @param  array<string, true>  $targets
     * @param  array<string, list<BlankDefault>>  $byWord
     */
    private function noteUntiedCall(TreeFile $file, Node $site, array $targets, array $byWord): void
    {
        $line = $site->getStartLine();
        $place = "{$file->path}:{$line}";
        $namedTarget = self::namedTargetOf($site);

        if ($namedTarget !== null && isset($targets[$namedTarget])) {
            $this->untiedCalls[$namedTarget] ??= "called outside a class it can follow at {$place}";

            return;
        }

        $word = self::wordOf($site);
        $candidates = $word === null ? [] : $byWord[$word] ?? [];

        foreach ($candidates as $default) {
            if (self::mayReach($site, $default)) {
                $this->untiedCalls[$default->target()] ??= "called or named where the tool cannot follow it at {$place}";
            }
        }
    }

    /**
     * The method a new or a static call on a named class reaches, none for any other node or a class named by self,
     * static or parent outside a class.
     */
    private static function namedTargetOf(Node $site): string|null
    {
        $isNamedCall = ($site instanceof New_ || $site instanceof StaticCall) && $site->class instanceof Name;

        if (! $isNamedCall || in_array($site->class->toLowerString(), self::SPECIAL_CLASSES, true)) {
            return null;
        }

        $className = $site->class->getAttribute('resolvedName', $site->class)->toString();

        if ($site instanceof New_) {
            return CallTargetReader::targetOf($className, CallTargetReader::CONSTRUCTOR);
        }

        return $site->name instanceof Identifier ? CallTargetReader::targetOf($className, $site->name->toString()) : null;
    }

    /**
     * The word in small letters of the method the node calls or names, none when it names none.
     */
    private static function wordOf(Node $site): string|null
    {
        $isMethodCall = $site instanceof MethodCall || $site instanceof NullsafeMethodCall || $site instanceof StaticCall;

        return match (true) {
            $isMethodCall && $site->name instanceof Identifier => $site->name->toLowerString(),
            $site instanceof Array_ && $site->items[1]?->value instanceof String_ => strtolower($site->items[1]->value->value),
            $site instanceof String_ => strtolower(Str::afterLast($site->value, '::')),
            default => null,
        };
    }

    /**
     * Whether a call or name the classes did not tie may reach the method: a callable naming it, a static call on a
     * class named by a value or written in a trait, or a call on an object written in the method's class or in a trait.
     */
    private static function mayReach(Node $site, BlankDefault $default): bool
    {
        $class = self::classOf($site);
        $isInTrait = $class instanceof Trait_;

        return match (true) {
            $site instanceof Array_, $site instanceof String_ => true,
            $site instanceof StaticCall => $isInTrait || ! $site->class instanceof Name,
            default => $isInTrait || $class === $default->class,
        };
    }

    /**
     * The class the node is written in, none outside a class.
     */
    private static function classOf(Node $node): ClassLike|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof ClassLike) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent;
    }

    /**
     * Makes the text an Option with its reads and calls, or notes why it is left.
     */
    private function writeOption(CodebaseTree $tree, BlankDefault $default): void
    {
        try {
            $this->assertConvertible($tree, $default);

            $replacements = new BlankDefaultReadFinder($default)->replacements();
            $edits = $this->argumentEditsOf($default);
        } catch (BlankDefaultLeft $left) {
            $this->reasons[spl_object_id($default->literal())] = $left->getMessage();

            return;
        }

        self::writeParameter($default);

        foreach ($replacements as $replacement) {
            self::replace($default->file, $replacement);
        }

        foreach ($edits as $edit) {
            self::editArgument($edit);
        }
    }

    /**
     * Refuses a text whose method or class the tool cannot follow to every call and read.
     *
     * @param  CodebaseTree  $tree
     * @param  BlankDefault  $default
     *
     * @throws BlankDefaultLeft
     */
    private function assertConvertible(CodebaseTree $tree, BlankDefault $default): void
    {
        $class = $default->class;
        $method = $default->method;

        if ($class instanceof Interface_ || $method->stmts === null) {
            throw BlankDefaultLeft::because('a method without a body, whose implementations take the same parameter');
        }

        if ($class instanceof Trait_) {
            throw BlankDefaultLeft::because('a method of a trait, called through the classes that use it');
        }

        if ($default->isConstructor() && $this->isValueClass($default->className)) {
            throw BlankDefaultLeft::because(self::valueReasonOf($default));
        }

        if ($default->isPromoted() && ! self::isOwnProperty($default)) {
            throw BlankDefaultLeft::because('a property read outside its class');
        }

        if (! self::isFollowed($default)) {
            throw BlankDefaultLeft::because('a public method of a class that may be extended, or one called on objects the tool cannot follow');
        }

        $this->assertOwnSignature($tree, $default);

        $untied = $this->untiedCalls[$default->target()] ?? null;

        if ($untied !== null) {
            throw BlankDefaultLeft::because($untied);
        }

        self::assertFreeNames($default->file, [
            Option::class,
            None::class,
        ]);
    }

    /**
     * Whether the class is a value built from arrays, read from the index of the tree.
     */
    private function isValueClass(string $class): bool
    {
        return array_any(OptionParameterValidator::valueBases(), $this->types->isBelow($class, ?));
    }

    /**
     * Why a property of a value class is left: a #[Present] text, one the frontend reads, or one read across the code.
     */
    private static function valueReasonOf(BlankDefault $default): string
    {
        if (self::hasAttribute($default->parameter->attrGroups, 'Present')) {
            return 'a #[Present] text an empty form field may give';
        }

        if (self::hasAttribute($default->class->attrGroups, 'TypeScript')) {
            return 'a property the frontend reads as a string';
        }

        return 'a property of a value built from arrays and read across the code';
    }

    /**
     * Whether one of the attribute groups holds an attribute of the short name.
     *
     * @param  list<AttributeGroup>  $groups
     * @param  string  $name
     */
    private static function hasAttribute(array $groups, string $name): bool
    {
        foreach ($groups as $group) {
            if (array_any($group->attrs, static fn (Attribute $attribute): bool => $attribute->name->getLast() === $name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether only the class reads the promoted property: a private one, or a protected one of a final class.
     */
    private static function isOwnProperty(BlankDefault $default): bool
    {
        $parameter = $default->parameter;

        return $parameter->isPrivate() || ($parameter->isProtected() && self::isFinal($default->class));
    }

    /**
     * Whether every call of the method names it with its class or on $this: a private method, or a static method or the
     * constructor of a class nothing extends.
     */
    private static function isFollowed(BlankDefault $default): bool
    {
        $method = $default->method;
        $isMadeOrStatic = $method->isStatic() || $default->isConstructor();

        return $method->isPrivate() || (self::isFinal($default->class) && $isMadeOrStatic);
    }

    /**
     * Whether nothing can extend the class.
     */
    private static function isFinal(ClassLike $class): bool
    {
        return $class instanceof Enum_ || ($class instanceof Class_ && $class->isFinal());
    }

    /**
     * Refuses a static method that fills in a method of a type above its class, which keeps the signature.
     *
     * @param  CodebaseTree  $tree
     * @param  BlankDefault  $default
     *
     * @throws BlankDefaultLeft
     */
    private function assertOwnSignature(CodebaseTree $tree, BlankDefault $default): void
    {
        $method = $default->method;

        if ($method->isPrivate() || $default->isConstructor()) {
            return;
        }

        $name = $method->name->toString();

        if (self::hasAttribute($method->attrGroups, 'Override')) {
            throw BlankDefaultLeft::because('it fills in a method of a type above its class');
        }

        foreach ($this->types->ancestorsOfDeclaration($default->class) as $ancestor) {
            if ($tree->methodOf($ancestor, $name) !== null) {
                throw BlankDefaultLeft::because("it fills in {$ancestor}::{$name}");
            }
        }
    }

    /**
     * Refuses a file that names another class by the short name of one the tool writes.
     *
     * @param  TreeFile  $file
     * @param  list<class-string>  $classes
     *
     * @throws BlankDefaultLeft
     */
    private static function assertFreeNames(TreeFile $file, array $classes): void
    {
        $imports = $file->imports();

        foreach ($classes as $class) {
            $short = strtolower(ClassNameText::shortName($class));
            $imported = $imports[$short] ?? $class;

            if ($imported !== $class) {
                throw BlankDefaultLeft::because("{$file->path} names {$imported} by the short name of {$class}");
            }
        }
    }

    /**
     * What each followed call does with its argument for the text.
     *
     * @param  BlankDefault  $default
     * @return list<ArgumentEdit>
     *
     * @throws BlankDefaultLeft when a call passes a text that may be blank, or cannot be read
     */
    private function argumentEditsOf(BlankDefault $default): array
    {
        $edits = [];

        foreach ($this->calls[$default->target()] ?? [] as [$file, $call]) {
            $edit = self::argumentEditOf($default, $file, $call);

            if ($edit !== null) {
                $edits[] = $edit;
            }
        }

        return $edits;
    }

    /**
     * What the call does with its argument for the text, none when it gives none.
     *
     * @param  BlankDefault  $default
     * @param  TreeFile  $file
     * @param  New_|StaticCall|MethodCall  $call
     *
     * @throws BlankDefaultLeft
     */
    private static function argumentEditOf(BlankDefault $default, TreeFile $file, New_|StaticCall|MethodCall $call): ArgumentEdit|null
    {
        $line = $call->getStartLine();
        $place = "{$file->path}:{$line}";

        if ($call->isPartialFunctionApplication()) {
            throw BlankDefaultLeft::because("passed on as a callable at {$place}");
        }

        $arguments = $call->getArgs();

        if (array_any($arguments, static fn (Arg $argument): bool => $argument->unpack)) {
            throw BlankDefaultLeft::because("called with spread arguments at {$place}");
        }

        $argument = self::argumentFor($arguments, $default);

        if ($argument === null) {
            return null;
        }

        if (BlankStringReader::isBlank($argument->value)) {
            return self::blankArgumentEditOf($file, $arguments, $argument);
        }

        if (self::isSureText($argument->value)) {
            self::assertFreeNames($file, [
                Some::class,
            ]);

            return new ArgumentEdit($file, $argument, ArgumentChange::WrappedInSome);
        }

        throw BlankDefaultLeft::because("a call passes a text that may be blank at {$place}");
    }

    /**
     * A blank argument is left out, or is new None() where a later argument keeps its place.
     *
     * @param  TreeFile  $file
     * @param  list<Arg>  $arguments
     * @param  Arg  $argument
     * @return ArgumentEdit
     *
     * @throws BlankDefaultLeft
     */
    private static function blankArgumentEditOf(TreeFile $file, array $arguments, Arg $argument): ArgumentEdit
    {
        if (! self::hasLaterPlacedArgument($arguments, $argument)) {
            return new ArgumentEdit($file, $argument, ArgumentChange::Dropped);
        }

        self::assertFreeNames($file, [
            None::class,
        ]);

        return new ArgumentEdit($file, $argument, ArgumentChange::ReplacedByNone);
    }

    /**
     * The argument a call gives for the parameter, by its name or by its place, none when it gives none.
     *
     * @param  list<Arg>  $arguments
     * @param  BlankDefault  $default
     * @return Arg|null
     */
    private static function argumentFor(array $arguments, BlankDefault $default): Arg|null
    {
        foreach ($arguments as $index => $argument) {
            $isNamed = $argument->name !== null && $argument->name->toString() === $default->name();
            $isPlaced = $argument->name === null && $index === $default->position;

            if ($isNamed || $isPlaced) {
                return $argument;
            }
        }

        return null;
    }

    /**
     * Whether an argument given by its place follows the argument, which then keeps its place.
     *
     * @param  list<Arg>  $arguments
     * @param  Arg  $argument
     */
    private static function hasLaterPlacedArgument(array $arguments, Arg $argument): bool
    {
        if ($argument->name !== null) {
            return false;
        }

        $next = (int) array_search($argument, $arguments, true) + 1;

        return array_any(array_slice($arguments, $next), static fn (Arg $later): bool => $later->name === null);
    }

    /**
     * Whether the value is a text that always has something in it: a literal, a text with words between its values,
     * a joined text with such a piece, or a class name.
     */
    private static function isSureText(Expr $value): bool
    {
        return match (true) {
            $value instanceof String_ => ! BlankStringReader::isBlank($value),
            $value instanceof InterpolatedString => array_any($value->parts, static fn (Node $part): bool => $part instanceof InterpolatedStringPart),
            $value instanceof Concat => self::isSureText($value->left) || self::isSureText($value->right),
            $value instanceof ClassConstFetch => $value->name instanceof Identifier && $value->name->toLowerString() === 'class',
            default => false,
        };
    }

    /**
     * Makes the parameter an Option that defaults to new None(), with its @param line.
     */
    private static function writeParameter(BlankDefault $default): void
    {
        $parameter = $default->parameter;
        $file = $default->file;
        $comment = ParameterTagLine::typed($default->method, $default->name(), self::OPTION_TYPE);

        $parameter->type = new Name('Option', ['resolvedName' => new FullyQualified(Option::class)]);
        $parameter->default = self::none();

        $parameter->default->setAttribute('parent', $parameter);

        $default->method->setDocComment(new Doc($comment));

        $file->import(Option::class);
        $file->import(None::class);

        $file->markChanged();
    }

    /**
     * Puts the new node in the old one's place, and links the new node's children to it.
     */
    private static function replace(TreeFile $file, NodeReplacement $replacement): void
    {
        $new = $replacement->new;

        $file->replace($replacement->old, $new);

        foreach ($new->getSubNodeNames() as $name) {
            if ($new->$name instanceof Node) {
                $new->$name->setAttribute('parent', $new);
            }
        }
    }

    /**
     * Leaves the argument out, or puts new None() or new Some() of its text in its place.
     */
    private static function editArgument(ArgumentEdit $edit): void
    {
        $argument = $edit->argument;
        $file = $edit->file;

        if ($edit->change->is(ArgumentChange::Dropped)) {
            $call = $argument->getAttribute('parent');

            $call->args = array_values(array_filter($call->args, static fn (Node $kept): bool => $kept !== $argument));
        } elseif ($edit->change->is(ArgumentChange::ReplacedByNone)) {
            $argument->value = self::none();

            $file->import(None::class);
        } else {
            $argument->value = self::some($argument->value);

            $file->import(Some::class);
        }

        $argument->value->setAttribute('parent', $argument);

        $file->markChanged();
    }

    /**
     * A new Some() of the value.
     */
    private static function some(Expr $value): New_
    {
        $name = new Name('Some', ['resolvedName' => new FullyQualified(Some::class)]);

        return new New_($name, [new Arg($value)]);
    }

    /**
     * A new None().
     */
    private static function none(): New_
    {
        return new New_(new Name('None', ['resolvedName' => new FullyQualified(None::class)]));
    }

    /**
     * Leaves the blank glue out of every implode and join in the code the rule judges.
     */
    private function dropJoinGlue(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            if (! BlankStringReader::isJudged($file->path, $tree->root())) {
                continue;
            }

            foreach (self::blanksOf($file) as $blank) {
                if ($blank->place->is(BlankStringPlace::ImplodeGlue)) {
                    self::dropGlue($file, $blank->literal);
                }
            }
        }
    }

    /**
     * Leaves the glue out of its call, which keeps its one other argument.
     */
    private static function dropGlue(TreeFile $file, String_ $glue): void
    {
        $call = $glue->getAttribute('parent')->getAttribute('parent');

        $call->args = [
            $call->args[1],
        ];

        $file->markChanged();
    }

    /**
     * Prints every blank string left in the code the rule judges, with what a person does about it.
     */
    private function listHandFixes(CodebaseTree $tree): void
    {
        $rootFolder = "{$tree->root()}/";

        foreach ($tree->files(self::MENTIONS) as $file) {
            if (! BlankStringReader::isJudged($file->path, $tree->root())) {
                continue;
            }

            $path = Str::after($file->path, $rootFolder);

            foreach (self::blanksOf($file) as $blank) {
                $line = $blank->literal->getStartLine();
                $reason = $this->reasons[spl_object_id($blank->literal)] ?? self::reasonOf($blank);

                fwrite(STDERR, "by hand: {$path}:{$line}: {$reason}\n");
            }
        }
    }

    /**
     * Every blank string literal of the file as its tree now holds it, with its place.
     *
     * @param  TreeFile  $file
     * @return list<BlankString>
     */
    private static function blanksOf(TreeFile $file): array
    {
        /** @var list<String_> $literals */
        $literals = $file->find(BlankStringReader::isBlank(...));

        return array_map(BlankStringReader::blankOf(...), $literals);
    }

    /**
     * What a person does with a blank string the tool did not look at as a default: a text built up from it, or what its
     * place asks for.
     */
    private static function reasonOf(BlankString $blank): string
    {
        if (self::isAccumulator($blank->literal)) {
            return self::ACCUMULATOR_REASON;
        }

        return self::REASONS[$blank->place->value];
    }

    /**
     * Whether the literal starts a variable or a property that a .= in the same function or class builds up.
     */
    private static function isAccumulator(String_ $literal): bool
    {
        $parent = $literal->getAttribute('parent');
        $name = self::startedNameOf($parent);

        if ($name === null) {
            return false;
        }

        return TreeFile::findIn(self::scopeOf($parent), self::appendsTo(?, $name)) !== [];
    }

    /**
     * The name of the variable or property the node gives its first value, none for any other node.
     */
    private static function startedNameOf(Node|null $node): string|null
    {
        $assigned = $node instanceof Assign ? $node->var : null;

        return match (true) {
            $assigned instanceof Variable && is_string($assigned->name) => $assigned->name,
            $assigned instanceof PropertyFetch && $assigned->name instanceof Identifier => $assigned->name->toString(),
            $node instanceof PropertyItem => $node->name->toString(),
            default => null,
        };
    }

    /**
     * The function or class the node is written in, none outside both.
     *
     * @param  Node  $node
     * @return list<Node>
     */
    private static function scopeOf(Node $node): array
    {
        $scope = $node->getAttribute('parent');

        while ($scope instanceof Node) {
            $isScope = $scope instanceof ClassMethod || $scope instanceof Function_ || $scope instanceof Closure
                || $scope instanceof ArrowFunction || $scope instanceof ClassLike;

            if ($isScope) {
                return [
                    $scope,
                ];
            }

            $scope = $scope->getAttribute('parent');
        }

        return [];
    }

    /**
     * Whether the node adds a text to the end of the variable or the property of the name.
     */
    private static function appendsTo(Node $node, string $name): bool
    {
        if (! $node instanceof AssignOp\Concat) {
            return false;
        }

        $target = $node->var;
        $isVariable = $target instanceof Variable && $target->name === $name;
        $isProperty = $target instanceof PropertyFetch && $target->name instanceof Identifier && $target->name->toString() === $name;

        return $isVariable || $isProperty;
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                return [
                    new ToolFixtureCase(
                        'a private text, a private promoted property and a final static method become Options with their reads and calls, and implode loses its blank glue',
                        new BlankStringWriter(),
                        [
                            'tests/Fixtures/RefactorTools/BlankStrings/Shelf.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a text read outside a check, one a call gives as a variable, a public method of a class that may be extended, an accumulator, a property and a value class are left',
                        new BlankStringWriter(),
                        [
                            'tests/Fixtures/RefactorTools/BlankStrings/Cabinet.php',
                            'tests/Fixtures/RefactorTools/BlankStrings/CabinetData.php',
                        ],
                    ),
                ];
            }
        };
    }
}
