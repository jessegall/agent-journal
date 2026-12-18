<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;
use Illuminate\Support\Str;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\Cast;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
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
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Function_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\BlankString;
use Tests\Architecture\Support\BlankStringPlace;
use Tests\Architecture\Support\BlankStringReader;
use Tests\Architecture\Validators\CodeStyle\OptionParameterValidator;
use Tools\Refactoring\PHP\Support\ArgumentChange;
use Tools\Refactoring\PHP\Support\ArgumentEdit;
use Tools\Refactoring\PHP\Support\BlankComparison;
use Tools\Refactoring\PHP\Support\BlankDefault;
use Tools\Refactoring\PHP\Support\BlankDefaultReadFinder;
use Tools\Refactoring\PHP\Support\BlankReturnPlan;
use Tools\Refactoring\PHP\Support\BlankReturnPlanner;
use Tools\Refactoring\PHP\Support\BlankTextVariable;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Exceptions\BlankDefaultLeft;
use Tools\Refactoring\PHP\Support\FollowedMethodChecker;
use Tools\Refactoring\PHP\Support\MethodCallIndex;
use Tools\Refactoring\PHP\Support\NodeReplacement;
use Tools\Refactoring\PHP\Support\OptionNodeBuilder;
use Tools\Refactoring\PHP\Support\ParameterTagLine;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeMethod;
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
            $this->writeTextQuestions(...),
            $this->writeTextRemovals(...),
            $this->writeTextOptions(...),
            $this->writeSameValueQuestions(...),
            $this->writeMatchRemovals(...),
            $this->writeJoinedPieces(...),
            $this->dropBlankResponseBodies(...),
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

            if ($className === null) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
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
     * @param  BlankDefault  $default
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
     * @return ArgumentEdit|null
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

        $arguments = array_values($call->getArgs());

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
     * @return bool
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

        $parameter->type = OptionNodeBuilder::optionType();
        $parameter->default = OptionNodeBuilder::none();

        self::linkChildren($parameter);

        $default->method->setDocComment(new Doc($comment));

        $file->import(Option::class);
        $file->import(None::class);

        $file->markChanged();
    }

    /**
     * Puts the new node in the old one's place, and links every node below the new one to its parent.
     */
    private static function replace(TreeFile $file, NodeReplacement $replacement): void
    {
        $file->replace($replacement->old, $replacement->new);

        self::linkChildren($replacement->new);
    }

    /**
     * Gives every node below the node its parent, so a node moved into a new one knows where it now stands.
     */
    private static function linkChildren(Node $node): void
    {
        foreach ($node->getSubNodeNames() as $name) {
            $children = is_array($node->$name) ? $node->$name : [$node->$name];

            foreach ($children as $child) {
                if ($child instanceof Node) {
                    $child->setAttribute('parent', $node);

                    self::linkChildren($child);
                }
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
            $argument->value = OptionNodeBuilder::none();

            $file->import(None::class);
        } else {
            $argument->value = OptionNodeBuilder::some($argument->value);

            $file->import(Some::class);
        }

        self::linkChildren($argument);

        $file->markChanged();
    }

    /**
     * Makes every method that returns a blank string return an Option of its text, with the methods that only return
     * its text and the places that read it, or notes why it is left.
     */
    private function writeOptionReturns(): void
    {
        $planner = new BlankReturnPlanner($this->calls, $this->checker, $this->textMethods);

        foreach ($this->textMethods as $method) {
            if ($planner->isConverted($method) || ! BlankReturnPlanner::hasBlankReturn($method)) {
                continue;
            }

            try {
                $plan = $planner->planOf($method);
            } catch (BlankDefaultLeft $left) {
                $this->noteReturnsLeft($method, $left);

                continue;
            }

            self::writeReturnPlan($plan);
        }
    }

    /**
     * Notes why the method's blank returns are left, on each blank string it returns.
     */
    private function noteReturnsLeft(TreeMethod $method, BlankDefaultLeft $left): void
    {
        foreach (BlankReturnPlanner::returnsOf($method->method) as $return) {
            $this->noteLeft($return, $left);
        }
    }

    /**
     * Notes why the tool left them on every blank string in the node.
     */
    private function noteLeft(Node $node, BlankDefaultLeft $left): void
    {
        foreach (TreeFile::findIn($node, BlankStringReader::isBlank(...)) as $literal) {
            $this->reasons[spl_object_id($literal)] = $left->getMessage();
        }
    }

    /**
     * Makes the methods of the plan return an Option, with their returned values first and then the places that read
     * them.
     */
    private static function writeReturnPlan(BlankReturnPlan $plan): void
    {
        foreach ($plan->methods as $method) {
            self::writeOptionReturnType($method);
        }

        $edits = [
            ...$plan->returns,
            ...$plan->reads,
        ];

        foreach ($edits as $edit) {
            self::replace($edit->file, $edit->replacement);

            $edit->file->importAll(OptionNodeBuilder::classesIn($edit->replacement->new));
        }
    }

    /**
     * Makes the method declare it returns an Option, with its @return line.
     */
    private static function writeOptionReturnType(TreeMethod $method): void
    {
        $classMethod = $method->method;
        $comment = ParameterTagLine::returnTyped($classMethod, self::OPTION_TYPE);

        $classMethod->returnType = OptionNodeBuilder::optionType();

        $classMethod->returnType->setAttribute('parent', $classMethod);

        $classMethod->setDocComment(new Doc($comment));

        $method->file->import(Option::class);

        $method->file->markChanged();
    }

    /**
     * Makes every local of a method that is given a text with a blank fallback keep the Option of the text, where its
     * reads allow it, or notes why it is left.
     */
    private function writeOptionLocals(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            if (! BlankStringReader::isJudged($file->path, $tree->root())) {
                continue;
            }

            foreach ($file->findInstances(Assign::class, self::isFallbackAssignment(...)) as $assignment) {
                $this->writeOptionLocal($file, $assignment);
            }
        }
    }

    /**
     * Whether the assignment gives a variable a text with a blank fallback, not a blank string alone, which starts a text
     * built up from it.
     */
    private static function isFallbackAssignment(Assign $assignment): bool
    {
        return ! BlankStringReader::isBlank($assignment->expr) && OptionNodeBuilder::hasBlankFallback($assignment->expr);
    }

    /**
     * Makes the local keep the Option of its text, with its reads, or notes why it is left.
     */
    private function writeOptionLocal(TreeFile $file, Assign $assignment): void
    {
        $option = OptionNodeBuilder::optionOf($assignment->expr);

        if (! BlankTextVariable::isLocalStatement($assignment) || OptionNodeBuilder::leavesBlank($option)) {
            return;
        }

        try {
            $local = BlankTextVariable::ofLocal($assignment);

            FollowedMethodChecker::assertFreeNames($file, OptionNodeBuilder::CLASSES);

            $replacements = new BlankDefaultReadFinder($local)->replacements();
        } catch (BlankDefaultLeft $left) {
            $this->noteLeft($assignment->expr, $left);

            return;
        }

        self::replace($file, new NodeReplacement($assignment->expr, $option));

        $file->importAll(OptionNodeBuilder::classesIn($option));

        foreach ($replacements as $replacement) {
            self::replace($file, $replacement);
        }
    }

    /**
     * Makes every comparison of getOrElse() of an Option and a blank string with a blank string ask the Option.
     */
    private function writeOptionQuestions(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            if (! BlankStringReader::isJudged($file->path, $tree->root())) {
                continue;
            }

            foreach ($file->findInstances(BinaryOp::class, self::isOrElseComparison(...)) as $comparison) {
                self::writeOptionQuestion($file, $comparison);
            }
        }
    }

    /**
     * Whether the operation compares getOrElse() of an Option and a blank string with a blank string.
     */
    private static function isOrElseComparison(BinaryOp $operation): bool
    {
        $subject = BlankComparison::subjectOf($operation);

        return $subject instanceof MethodCall && OptionNodeBuilder::hasBlankFallback($subject);
    }

    /**
     * Puts the question the Option answers in place of the comparison.
     */
    private static function writeOptionQuestion(TreeFile $file, Expr $comparison): void
    {
        /** @var MethodCall $subject */
        $subject = BlankComparison::subjectOf($comparison);
        $question = BlankComparison::questionOf($subject->var, $comparison);

        self::replace($file, new NodeReplacement($comparison, $question));
    }

    /**
     * Puts the question an Option of the text answers in place of each comparison of a plain text with a blank string:
     * Option::fromText($text)->isEmpty() holds exactly when the text is null or has no characters.
     */
    private function writeTextQuestions(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            if (! BlankStringReader::isJudged($file->path, $tree->root())) {
                continue;
            }

            foreach ($file->findInstances(BinaryOp::class, self::isTextComparison(...)) as $comparison) {
                self::writeTextQuestion($file, $comparison);
            }
        }
    }

    /**
     * Whether the operation compares a value with a blank string.
     */
    private static function isTextComparison(BinaryOp $operation): bool
    {
        return BlankComparison::subjectOf($operation) !== null;
    }

    /**
     * Puts the question the Option of the compared text answers in place of the comparison.
     */
    private static function writeTextQuestion(TreeFile $file, Expr $comparison): void
    {
        /** @var Expr $subject */
        $subject = BlankComparison::subjectOf($comparison);
        $option = OptionNodeBuilder::fromText($subject);
        $question = BlankComparison::questionOf($option, $comparison);

        self::replace($file, new NodeReplacement($comparison, $question));

        $file->import(Option::class);
    }

    /**
     * Makes every str_replace() and str_ireplace() that replaces with a blank string Str::remove(), or notes why it is
     * left.
     */
    private function writeTextRemovals(CodebaseTree $tree): void
    {
        $functions = array_keys(self::REPLACE_FUNCTIONS);

        foreach ($tree->files($functions) as $file) {
            if (! BlankStringReader::isJudged($file->path, $tree->root())) {
                continue;
            }

            foreach ($file->findInstances(FuncCall::class, self::isBlankReplace(...)) as $call) {
                $this->writeTextRemoval($file, $call);
            }
        }
    }

    /**
     * Whether the call is str_replace() or str_ireplace() with three plain arguments, the second a blank string.
     */
    private static function isBlankReplace(FuncCall $call): bool
    {
        $isReplace = $call->name instanceof Name && isset(self::REPLACE_FUNCTIONS[$call->name->toLowerString()]);

        if (! $isReplace || $call->isPartialFunctionApplication() || count($call->args) !== 3) {
            return false;
        }

        $arguments = $call->getArgs();
        $isPlain = array_all($arguments, self::isPlainArgument(...));

        return $isPlain && BlankStringReader::isBlank($arguments[1]->value);
    }

    /**
     * Makes every Option::fromValue() whose empty value is a blank string Option::fromText(), which is empty for it too.
     */
    private function writeTextOptions(CodebaseTree $tree): void
    {
        foreach ($tree->files(['fromValue(']) as $file) {
            if (! BlankStringReader::isJudged($file->path, $tree->root())) {
                continue;
            }

            foreach ($file->findInstances(StaticCall::class, self::isBlankEmptyValue(...)) as $call) {
                $text = OptionNodeBuilder::fromText($call->getArgs()[0]->value);

                self::replace($file, new NodeReplacement($call, $text));

                $file->import(Option::class);
            }
        }
    }

    /**
     * Whether the call is Option::fromValue() of a value with a blank string as the value that means none.
     */
    private static function isBlankEmptyValue(StaticCall $call): bool
    {
        $isFromValue = $call->name instanceof Identifier && $call->name->toString() === 'fromValue'
            && $call->class instanceof Name && $call->class->getLast() === 'Option';

        if (! $isFromValue || $call->isPartialFunctionApplication() || count($call->args) !== 2) {
            return false;
        }

        $arguments = $call->getArgs();

        return array_all($arguments, self::isPlainArgument(...)) && BlankStringReader::isBlank($arguments[1]->value);
    }

    /**
     * Puts the question whether two Options hold the same value in place of each comparison of an Option's value or a
     * blank string with another value.
     */
    private function writeSameValueQuestions(CodebaseTree $tree): void
    {
        foreach ($tree->files(['getOrElse(']) as $file) {
            if (! BlankStringReader::isJudged($file->path, $tree->root())) {
                continue;
            }

            foreach ($file->findInstances(BinaryOp::class, self::isOrElseValueComparison(...)) as $comparison) {
                self::writeSameValueQuestion($file, $comparison);
            }
        }
    }

    /**
     * Whether the node tells identical or not identical with getOrElse('') of an Option on one side.
     */
    private static function isOrElseValueComparison(BinaryOp $comparison): bool
    {
        $isTest = $comparison instanceof BinaryOp\Identical || $comparison instanceof BinaryOp\NotIdentical;

        return $isTest && (self::isBlankOrElse($comparison->left) || self::isBlankOrElse($comparison->right));
    }

    /**
     * Whether the node reads an Option's value with a blank string when it is empty.
     *
     * @phpstan-assert-if-true MethodCall $node
     */
    private static function isBlankOrElse(Expr $node): bool
    {
        $isOrElse = $node instanceof MethodCall && $node->name instanceof Identifier
            && $node->name->toString() === 'getOrElse' && ! $node->isPartialFunctionApplication();

        return $isOrElse && count($node->getArgs()) === 1 && BlankStringReader::isBlank($node->getArgs()[0]->value);
    }

    /**
     * Asks the Option whether the other side, as an Option, holds the same value.
     */
    private static function writeSameValueQuestion(TreeFile $file, BinaryOp $comparison): void
    {
        $isLeft = self::isBlankOrElse($comparison->left);
        $option = $isLeft ? $comparison->left : $comparison->right;
        $other = $isLeft ? $comparison->right : $comparison->left;

        /** @var MethodCall $option */
        $otherOption = self::isBlankOrElse($other) ? $other->var : OptionNodeBuilder::fromText($other);
        $question = new MethodCall($option->var, new Identifier('isSameAs'), [new Arg($otherOption)]);
        $answer = $comparison instanceof BinaryOp\NotIdentical ? new BooleanNot($question) : $question;

        self::replace($file, new NodeReplacement($comparison, $answer));

        $file->import(Option::class);
    }

    /**
     * Makes every text cast of preg_replace() with a blank replacement MatchRemover::remove(), which gives the same text.
     */
    private function writeMatchRemovals(CodebaseTree $tree): void
    {
        foreach ($tree->files(['preg_replace(']) as $file) {
            if (! BlankStringReader::isJudged($file->path, $tree->root())) {
                continue;
            }

            foreach ($file->findInstances(Cast\String_::class, self::isBlankPatternReplace(...)) as $cast) {
                /** @var FuncCall $call */
                $call = $cast->expr;
                $arguments = $call->getArgs();
                $removal = new StaticCall(new Name('MatchRemover'), 'remove', [
                    $arguments[0],
                    $arguments[2],
                ]);

                self::replace($file, new NodeReplacement($cast, $removal));

                $file->import(MatchRemover::class);
            }
        }
    }

    /**
     * Whether the cast reads preg_replace() of three plain arguments as a text, the replacement a blank string.
     */
    private static function isBlankPatternReplace(Cast\String_ $cast): bool
    {
        $call = $cast->expr;
        $isReplace = $call instanceof FuncCall && $call->name instanceof Name
            && $call->name->toLowerString() === 'preg_replace' && ! $call->isPartialFunctionApplication();

        if (! $isReplace || count($call->args) !== 3) {
            return false;
        }

        $arguments = $call->getArgs();

        return array_all($arguments, self::isPlainArgument(...)) && BlankStringReader::isBlank($arguments[1]->value);
    }

    /**
     * Makes every text built up from a blank string with .= a list of its pieces, joined once after the last one: a
     * text read before its last piece is added is left.
     */
    private function writeJoinedPieces(CodebaseTree $tree): void
    {
        foreach ($tree->files(['.=']) as $file) {
            if (! BlankStringReader::isJudged($file->path, $tree->root())) {
                continue;
            }

            foreach ($file->findInstances(Assign::class, self::isBlankTextStart(...)) as $start) {
                self::writeJoinedPiecesOf($file, $start);
            }
        }
    }

    /**
     * Whether the statement gives a variable a blank string as its first value.
     */
    private static function isBlankTextStart(Assign $assign): bool
    {
        $isStatement = $assign->getAttribute('parent') instanceof Expression;

        $isNamedVariable = $assign->var instanceof Variable && is_string($assign->var->name);

        return $isStatement && $isNamedVariable && BlankStringReader::isBlank($assign->expr);
    }

    /**
     * Collects the pieces the text is built up from in a list, and joins them after the statement that adds the last.
     */
    private static function writeJoinedPiecesOf(TreeFile $file, Assign $start): void
    {
        /** @var Variable $variable */
        $variable = $start->var;
        /** @var string $name */
        $name = $variable->name;
        $statement = $start->getAttribute('parent');
        $owner = $statement->getAttribute('parent');
        /** @var list<AssignOp\Concat> $appends */
        $appends = TreeFile::findIn(self::scopeOf($start), self::appendsTo(?, $name));
        $isStatementAppend = array_all($appends, self::isStatementAppend(...));
        $hasStatements = $owner instanceof Node && property_exists($owner, 'stmts') && is_array($owner->stmts);

        if ($appends === [] || ! $isStatementAppend || ! $hasStatements) {
            return;
        }

        $lastEnd = max(array_map(static fn (Node $append): int => $append->getEndFilePos(), $appends));
        $reads = TreeFile::findIn(self::scopeOf($start), self::readsVariable(?, $name, $variable, $appends));
        $isReadEarly = array_any($reads, static fn (Node $read): bool => $read->getStartFilePos() < $lastEnd);
        $lastIndex = self::indexHolding($owner->stmts, $lastEnd);

        if ($isReadEarly || $lastIndex === null) {
            return;
        }

        $pieces = new Variable("{$name}Pieces");
        $start->var = $pieces;
        $start->expr = new Array_([], ['kind' => Array_::KIND_SHORT]);

        foreach ($appends as $append) {
            $piece = new Assign(new ArrayDimFetch(new Variable("{$name}Pieces")), $append->expr);

            self::replace($file, new NodeReplacement($append, $piece));
        }

        $join = new FuncCall(new Name('implode'), [new Arg(new Variable("{$name}Pieces"))]);
        $joined = new Expression(new Assign(new Variable($name), $join));

        array_splice($owner->stmts, $lastIndex + 1, 0, [$joined]);

        self::linkChildren($owner);

        $file->markChanged();
    }

    /**
     * Whether the .= stands as a statement of its own.
     */
    private static function isStatementAppend(Node $append): bool
    {
        return $append->getAttribute('parent') instanceof Expression;
    }

    /**
     * Whether the node reads the variable, other than where the text starts or a piece is added.
     *
     * @param  list<Node>  $appends
     * @return bool
     */
    private static function readsVariable(Node $node, string $name, Variable $started, array $appends): bool
    {
        $isVariable = $node instanceof Variable && $node->name === $name && $node !== $started;
        $appended = array_map(static fn (Node $append): mixed => $append->var ?? null, $appends);

        return $isVariable && ! in_array($node, $appended, true);
    }

    /**
     * The place of the statement that holds the given end of code, none when no statement of the list holds it.
     *
     * @param  array<int, Node>  $statements
     * @return int|null
     */
    private static function indexHolding(array $statements, int $end): int|null
    {
        foreach ($statements as $index => $statement) {
            if ($statement->getStartFilePos() <= $end && $statement->getEndFilePos() >= $end) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Leaves out the blank body of every new Response, as a response has none unless it is given one.
     */
    private function dropBlankResponseBodies(CodebaseTree $tree): void
    {
        foreach ($tree->files(['new Response(']) as $file) {
            if (! BlankStringReader::isJudged($file->path, $tree->root())) {
                continue;
            }

            foreach ($file->findInstances(New_::class, self::isBlankResponse(...)) as $response) {
                $status = $response->getArgs()[1]->value;

                $response->args = [
                    new Arg($status, name: new Identifier('status')),
                ];

                $file->markChanged();
            }
        }
    }

    /**
     * Whether the node makes a Response of a blank body and a status, given by their places.
     */
    private static function isBlankResponse(New_ $response): bool
    {
        $isResponse = $response->class instanceof Name && $response->class->getLast() === 'Response';

        if (! $isResponse || $response->isPartialFunctionApplication() || count($response->args) !== 2) {
            return false;
        }

        $arguments = $response->getArgs();

        return array_all($arguments, self::isPlainArgument(...)) && BlankStringReader::isBlank($arguments[0]->value);
    }

    /**
     * Whether the argument is given by its place, not by name or spread.
     */
    private static function isPlainArgument(Arg $argument): bool
    {
        return $argument->name === null && ! $argument->unpack && ! $argument->byRef;
    }

    /**
     * Puts Str::remove() of the replace's search and subject in its place, telling small letters from capitals as it
     * did, or notes why it is left.
     */
    private function writeTextRemoval(TreeFile $file, FuncCall $replace): void
    {
        try {
            FollowedMethodChecker::assertFreeNames($file, [
                Str::class,
            ]);
        } catch (BlankDefaultLeft $left) {
            $this->noteLeft($replace, $left);

            return;
        }

        /** @var Name $function */
        $function = $replace->name;
        $arguments = $replace->getArgs();
        $removeArguments = [
            $arguments[0],
            $arguments[2],
        ];

        if (! self::REPLACE_FUNCTIONS[$function->toLowerString()]) {
            $removeArguments[] = new Arg(new ConstFetch(new Name('false')));
        }

        $class = new Name('Str', ['resolvedName' => new FullyQualified(Str::class)]);
        $removal = new StaticCall($class, self::REMOVE, $removeArguments);

        self::replace($file, new NodeReplacement($replace, $removal));

        $file->import(Str::class);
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
                    new ToolFixtureCase(
                        'str_replace and str_ireplace with a blank replacement become Str::remove, and one with another replacement or a count is left',
                        new BlankStringWriter(),
                        [
                            'tests/Fixtures/RefactorTools/BlankStrings/Label.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a local given a looked-up text, or the text of an Option, with a blank fallback keeps the Option, and getOrElse compared with a blank string asks the Option; a local read outside a check and a fallback after a property are left',
                        new BlankStringWriter(),
                        [
                            'tests/Fixtures/RefactorTools/BlankStrings/Drawer.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a private method and a final static method that return a blank string return an Option, with a method that hands it back and the comparisons and locals that read it; one read as a text is left',
                        new BlankStringWriter(),
                        [
                            'tests/Fixtures/RefactorTools/BlankStrings/Ledger.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'an Option of a value whose empty value is a blank string is an Option of a text, and a response leaves its blank body out',
                        new BlankStringWriter(),
                        [
                            'tests/Fixtures/RefactorTools/BlankStrings/Gate.php',
                        ],
                    ),
                ];
            }
        };
    }
}
