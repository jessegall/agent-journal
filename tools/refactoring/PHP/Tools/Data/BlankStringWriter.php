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
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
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
 * Fixes what BlankStringValidator finds where the fix is mechanical, each only where it follows every read and call:
 * - a text parameter of a method, or a private promoted property, that defaults to a blank string becomes an Option
 *   defaulting to new None(), and at every call a blank argument is left out and a sure text goes into new Some();
 * - a method that returns a blank string returns an Option of its text, with the methods that only return its text;
 * - a local given a text with a blank fallback (?? '', a ternary, getOrElse('')) keeps the Option instead;
 * - the reads of such a text change with it: a comparison with a blank string asks the Option, and a read such a
 *   comparison guards takes the text out with get();
 * - getOrElse('') compared with a blank string asks the Option, str_replace() and str_ireplace() that replace with a
 *   blank string are Str::remove(), and implode or join with blank glue loses the glue.
 * Every blank string it leaves where the rule judges is printed as "by hand: <file>:<line>: <reason>". It reads the
 * calls of the whole tree, so run it without --in. Takes no arguments.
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
     * The type the @param or @return line of a converted text gives.
     */
    private const string OPTION_TYPE = 'Option<string>';

    /**
     * The functions that replace a text, each with whether it tells small letters from capitals.
     */
    private const array REPLACE_FUNCTIONS = [
        'str_replace' => true,
        'str_ireplace' => false,
    ];

    /**
     * The method of Str that removes a text from another.
     */
    private const string REMOVE = 'remove';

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
     * Every call of the methods the tool may change, read once per run.
     */
    private MethodCallIndex $calls;

    /**
     * Whether the tool can follow a method to every call, read from the index of the run.
     */
    private FollowedMethodChecker $checker;

    /**
     * Every method of the code the rule judges that returns a text, by the method as a call names it.
     *
     * @var array<string, TreeMethod>
     */
    private array $textMethods = [];

    /**
     * Why each blank string the tool tried to fix was left, by the object id of its literal.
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
            $this->writeOptionReturns(...),
            $this->writeOptionLocals(...),
            $this->writeOptionQuestions(...),
            $this->writeTextRemovals(...),
            $this->dropJoinGlue(...),
            $this->listHandFixes(...),
        ];
    }

    /**
     * Reads the calls of the methods the tool may change, then makes every text with a blank default an Option where
     * its reads and calls allow it, the last parameter of a method first, so a call's arguments are left out from its
     * end.
     */
    private function writeOptions(CodebaseTree $tree): void
    {
        $this->types = new TypeFamilyIndex($tree);
        $this->reasons = [];

        $defaults = $this->blankDefaultsIn($tree);

        $this->textMethods = self::textMethodsIn($tree);

        $followed = array_filter($this->textMethods, FollowedMethodChecker::isFollowed(...));
        $indexed = [
            ...$defaults,
            ...array_values($followed),
        ];

        $this->calls = MethodCallIndex::of($tree, $indexed);
        $this->checker = new FollowedMethodChecker($tree, $this->types, $this->calls);

        foreach ($defaults as $default) {
            $this->writeOption($default);
        }
    }

    /**
     * Every method of a named class in the code the rule judges that declares it returns a text, by the method as a
     * call names it.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, TreeMethod>
     */
    private static function textMethodsIn(CodebaseTree $tree): array
    {
        $methods = [];

        foreach ($tree->files(self::TEXT_TYPE) as $file) {
            if (BlankStringReader::isJudged($file->path, $tree->root())) {
                array_push($methods, ...self::textMethodsOf($file));
            }
        }

        $targets = array_map(static fn (TreeMethod $method): string => $method->target(), $methods);

        return array_combine($targets, $methods);
    }

    /**
     * Every method of a named class in the file that declares it returns a text.
     *
     * @param  TreeFile  $file
     * @return list<TreeMethod>
     */
    private static function textMethodsOf(TreeFile $file): array
    {
        $methods = [];

        foreach ($file->nodesOf(ClassLike::class) as $class) {
            $className = $class->namespacedName?->toString();

            foreach ($className === null ? [] : $class->getMethods() as $method) {
                if (self::returnsText($method)) {
                    $methods[] = new TreeMethod($file, $class, $className, $method);
                }
            }
        }

        return $methods;
    }

    /**
     * Whether the method declares it returns a text.
     */
    private static function returnsText(ClassMethod $method): bool
    {
        $type = $method->returnType;

        return $type instanceof Identifier && $type->toLowerString() === self::TEXT_TYPE;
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
     * Makes the text an Option with its reads and calls, or notes why it is left.
     */
    private function writeOption(BlankDefault $default): void
    {
        try {
            $this->assertConvertible($default);

            $replacements = new BlankDefaultReadFinder($default->variable())->replacements();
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
     * @throws BlankDefaultLeft
     */
    private function assertConvertible(BlankDefault $default): void
    {
        $this->checker->assertOwnBody($default);

        if ($default->isConstructor() && $this->isValueClass($default->className)) {
            throw BlankDefaultLeft::because(self::valueReasonOf($default));
        }

        if ($default->isPromoted() && ! self::isOwnProperty($default)) {
            throw BlankDefaultLeft::because('a property read outside its class');
        }

        $this->checker->assertFollowed($default);

        FollowedMethodChecker::assertFreeNames($default->file, [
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
        if (FollowedMethodChecker::hasAttribute($default->parameter->attrGroups, 'Present')) {
            return 'a #[Present] text an empty form field may give';
        }

        if (FollowedMethodChecker::hasAttribute($default->class->attrGroups, 'TypeScript')) {
            return 'a property the frontend reads as a string';
        }

        return 'a property of a value built from arrays and read across the code';
    }

    /**
     * Whether only the class reads the promoted property: a private one, or a protected one of a final class.
     */
    private static function isOwnProperty(BlankDefault $default): bool
    {
        $parameter = $default->parameter;

        return $parameter->isPrivate() || ($parameter->isProtected() && FollowedMethodChecker::isFinal($default->class));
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

        foreach ($this->calls->callsOf($default->target()) as [$file, $call]) {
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
            FollowedMethodChecker::assertFreeNames($file, [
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

        FollowedMethodChecker::assertFreeNames($file, [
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
