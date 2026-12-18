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
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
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
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Trait_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\BlankString;
use Tests\Architecture\Support\BlankStringPosition;
use Tests\Architecture\Support\BlankStringReader;
use Tools\Refactoring\PHP\Support\ArgumentChange;
use Tools\Refactoring\PHP\Support\ArgumentEdit;
use Tools\Refactoring\PHP\Support\BlankComparison;
use Tools\Refactoring\PHP\Support\BlankDefault;
use Tools\Refactoring\PHP\Support\BlankDefaultReadFinder;
use Tools\Refactoring\PHP\Support\BlankReturnPlan;
use Tools\Refactoring\PHP\Support\BlankReturnPlanner;
use Tools\Refactoring\PHP\Support\BlankTextVariable;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentationComment;
use Tools\Refactoring\PHP\Support\Exceptions\BlankDefaultLeft;
use Tools\Refactoring\PHP\Support\Exceptions\ValueFlowStopped;
use Tools\Refactoring\PHP\Support\FileReplacement;
use Tools\Refactoring\PHP\Support\FlowParameter;
use Tools\Refactoring\PHP\Support\FollowedMethodValidator;
use Tools\Refactoring\PHP\Support\MethodCallIndex;
use Tools\Refactoring\PHP\Support\NodeReplacement;
use Tools\Refactoring\PHP\Support\OptionNodeBuilder;
use Tools\Refactoring\PHP\Support\ParameterTagLine;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeMethod;
use Tools\Refactoring\PHP\Support\TreeNodeIndex;
use Tools\Refactoring\PHP\Support\TreeTypeReader;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;
use Tools\Refactoring\PHP\Support\ValueChain;
use Tools\Refactoring\PHP\Support\ValueFlowTracer;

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
     * The kinds of node the tool, its call index and its tracer read, walked once per run.
     */
    private const array INDEXED_NODES = [
        ClassLike::class,
        Arg::class,
        PropertyFetch::class,
        NullsafePropertyFetch::class,
        ...MethodCallIndex::CALL_SITES,
    ];

    /**
     * The type the @param or @return line of a converted text gives.
     */
    private const string OPTION_TYPE = 'Option<string>';

    /**
     * The functions that replace a text, each with whether small letters and capitals differ to it.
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
     * The short name of the Option class, as a doc comment writes it.
     */
    private const string OPTION_NAME = 'Option';

    /**
     * What a user does with a blank string the tool leaves, by the place it stands in.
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
    private FollowedMethodValidator $validator;

    /**
     * Every method of the code the rule judges that returns a text, by the method as a call names it.
     *
     * @var array<string, TreeMethod>
     */
    private array $textMethods = [];

    /**
     * Every method of the code the rule judges with a parameter that is a plain text or an Option.
     *
     * @var list<TreeMethod>
     */
    private array $parameterMethods = [];

    /**
     * Follows a text from where it starts to every parameter and property it is handed on to, built once per run.
     */
    private ValueFlowTracer $flow;

    /**
     * The nodes of the kinds the tool and its tracer read, from one walk of each file of the tree, built once per run.
     */
    private TreeNodeIndex $nodes;

    /**
     * The folder of the project the run works on.
     */
    private string $root;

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
            $this->writeHandedTexts(...),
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
        $this->root = $tree->root();
        $this->nodes = TreeNodeIndex::of($tree, self::INDEXED_NODES);

        $methods = $this->judgedMethods();
        $defaults = self::blankDefaultsOf($methods);

        $this->textMethods = self::textMethodsOf($methods);

        $followed = array_filter($this->textMethods, FollowedMethodValidator::isFollowed(...));

        $this->parameterMethods = array_values(array_filter($methods, self::takesText(...)));

        $indexed = [
            ...$defaults,
            ...array_values($followed),
            ...$this->parameterMethods,
        ];

        $this->calls = MethodCallIndex::of($tree, $indexed, $this->nodes);
        $this->validator = new FollowedMethodValidator($tree, $this->types, $this->calls);
        $this->flow = new ValueFlowTracer($tree, $this->types, $this->calls, $this->nodes, $this->parameterMethods, self::isTextOrOption(...), self::isPlainText(...), $this->isJudgedFile(...));

        $origins = [
            ...$defaults,
            ...$this->passedBlanksOf($defaults),
        ];

        foreach ($origins as $origin) {
            $this->writeOption($origin);
        }
    }

    /**
     * Whether the rule judges the file, so the tool follows its reads.
     */
    private function isJudgedFile(TreeFile $file): bool
    {
        return BlankStringReader::isJudged($file->path, $this->root);
    }

    /**
     * What each read of the promoted property on an object of its class outside the class becomes, in its own file.
     *
     * @param  BlankDefault  $default
     * @param  BlankDefaultReadFinder  $finder
     * @return list<FileReplacement>
     *
     * @throws BlankDefaultLeft when an object the property is read on cannot be told apart from the class
     */
    private function foreignReadReplacementsOf(BlankDefault $default, BlankDefaultReadFinder $finder): array
    {
        try {
            $reads = $this->flow->foreignReadsOf($default);
        } catch (ValueFlowStopped $stopped) {
            throw BlankDefaultLeft::because($stopped->getMessage());
        }

        $replacements = [];

        foreach ($reads as [$file, $read]) {
            $replacement = self::foreignReplacementOf($finder, $file, $read);

            if ($replacement !== null) {
                $replacements[] = new FileReplacement($file, $replacement);
            }
        }

        return $replacements;
    }

    /**
     * What the read of the property in another file becomes, with that file named when the read cannot change.
     *
     * @param  BlankDefaultReadFinder  $finder
     * @param  TreeFile  $file
     * @param  PropertyFetch|NullsafePropertyFetch  $read
     * @return NodeReplacement|null
     *
     * @throws BlankDefaultLeft
     */
    private static function foreignReplacementOf(BlankDefaultReadFinder $finder, TreeFile $file, PropertyFetch|NullsafePropertyFetch $read): NodeReplacement|null
    {
        try {
            return $finder->replacementOfRead($read);
        } catch (BlankDefaultLeft $left) {
            throw BlankDefaultLeft::because("{$left->getMessage()} in {$file->path}");
        }
    }

    /**
     * Every method of a named class in the code the rule judges, read from the node index.
     *
     * @return list<TreeMethod>
     */
    private function judgedMethods(): array
    {
        $methods = [];

        foreach ($this->nodes->nodesOf(ClassLike::class) as [$file, $class]) {
            $className = $class->namespacedName?->toString();
            $isJudged = $className !== null && $this->isJudgedFile($file);

            foreach ($isJudged ? $class->getMethods() : [] as $method) {
                $methods[] = new TreeMethod($file, $class, $className, $method);
            }
        }

        return $methods;
    }

    /**
     * Whether the method has a parameter that is a plain text or an Option, a place a text is handed to.
     */
    private static function takesText(TreeMethod $method): bool
    {
        return array_any($method->method->params, self::isTextOrOption(...));
    }

    /**
     * Whether the parameter or the hooked property is a plain text, given by value, or an Option.
     */
    private static function isTextOrOption(Param|Property $holder): bool
    {
        return self::isPlainText($holder) || self::isOptionParameter($holder);
    }

    /**
     * Whether the parameter is a plain string given by value, with any default or none, or the hooked property a plain
     * string.
     */
    private static function isPlainText(Param|Property $holder): bool
    {
        $isText = $holder->type instanceof Identifier && $holder->type->toLowerString() === self::TEXT_TYPE;
        $isPlain = $holder instanceof Property || self::isByValue($holder);

        return $isText && $isPlain;
    }

    /**
     * Whether the parameter is one named value given by value.
     */
    private static function isByValue(Param $parameter): bool
    {
        return $parameter->var instanceof Variable && is_string($parameter->var->name) && ! $parameter->variadic && ! $parameter->byRef;
    }

    /**
     * Whether the parameter or the hooked property is declared an Option.
     */
    private static function isOptionParameter(Param|Property $holder): bool
    {
        return $holder->type instanceof Name && $holder->type->getLast() === self::OPTION_NAME;
    }

    /**
     * Each plain text parameter a call gives a blank string, which becomes the place an Option starts, except the ones
     * that default to a blank string and start one already; read from the blank arguments, which are few.
     *
     * @param  list<BlankDefault>  $defaults
     * @return list<BlankDefault>
     */
    private function passedBlanksOf(array $defaults): array
    {
        $started = array_map(static fn (BlankDefault $default): Param => $default->parameter, $defaults);
        $passed = [];

        foreach ($this->nodes->nodesOf(Arg::class) as [$file, $argument]) {
            $call = $argument->getAttribute('parent');
            $isCall = self::isBlankArgument($argument) && ($call instanceof New_ || $call instanceof StaticCall || $call instanceof MethodCall);
            $method = $isCall && $this->isJudgedFile($file) ? $this->flow->methodCalledBy($call) : null;

            if ($method !== null) {
                foreach ($this->blankArgumentsOf($method, $call) as $position => $literal) {
                    $parameter = $method->method->params[$position];

                    if (! in_array($parameter, $started, true)) {
                        $started[] = $parameter;

                        $passed[] = new BlankDefault($method->file, $method->class, $method->className, $method->method, $parameter, $position, $literal);
                    }
                }
            }
        }

        return $passed;
    }

    /**
     * Whether the argument is a blank string.
     */
    private static function isBlankArgument(Arg $argument): bool
    {
        return BlankStringReader::isBlank($argument->value);
    }

    /**
     * The blank strings the call gives the method's plain text parameters, by the parameter's place.
     *
     * @param  TreeMethod  $method
     * @param  New_|StaticCall|MethodCall  $call
     * @return array<int, String_>
     */
    private function blankArgumentsOf(TreeMethod $method, New_|StaticCall|MethodCall $call): array
    {
        $blanks = [];

        if ($call->isPartialFunctionApplication()) {
            return [];
        }

        $arguments = array_values($call->getArgs());

        foreach ($method->method->params as $position => $parameter) {
            $argument = ValueFlowTracer::argumentFor($arguments, $parameter, $position);

            if ($argument !== null && self::isPlainText($parameter) && BlankStringReader::isBlank($argument->value)) {
                /** @var String_ $literal */
                $literal = $argument->value;

                $blanks[$position] = $literal;
            }
        }

        return $blanks;
    }

    /**
     * Wraps every text a call hands to a parameter that is an Option: a text that always has something in it in
     * new Some(), any other text through Option::fromText, a blank one left out or given as new None().
     */
    private function writeHandedTexts(): void
    {
        foreach ($this->parameterMethods as $method) {
            foreach ($method->method->params as $position => $parameter) {
                if (self::isOptionParameter($parameter)) {
                    $this->writeHandedTextsTo($method, $parameter, $position);
                }
            }
        }
    }

    /**
     * Wraps the text each call of the method hands to its Option parameter.
     */
    private function writeHandedTextsTo(TreeMethod $method, Param $parameter, int $position): void
    {
        foreach ($this->flow->callsOf($method) as [$file, $call]) {
            if ($call->isPartialFunctionApplication()) {
                continue;
            }

            $argument = ValueFlowTracer::argumentFor(array_values($call->getArgs()), $parameter, $position);
            $change = $argument === null ? null : self::handedChangeOf($argument);

            if ($change !== null) {
                self::editArgument(new ArgumentEdit($file, $argument, $change));
            }
        }
    }

    /**
     * What a text handed to an Option parameter becomes, none for a value that is no text.
     */
    private static function handedChangeOf(Arg $argument): ArgumentChange|null
    {
        $value = $argument->value;
        $class = TreeMethod::classOf($argument);

        if (BlankStringReader::isBlank($value)) {
            if (self::hasLaterPlacedArgument(array_values($argument->getAttribute('parent')->getArgs()), $argument)) {
                return ArgumentChange::ReplacedByNone;
            }

            return ArgumentChange::Dropped;
        }

        if (self::isSureText($value)) {
            return ArgumentChange::WrappedInSome;
        }

        $isClass = $class instanceof Class_ || $class instanceof Trait_ || $class instanceof Enum_;
        $isText = $isClass && TreeTypeReader::valueTypeOf($value, $class) === self::TEXT_TYPE;

        if ($isText) {
            return ArgumentChange::TakenFromText;
        }

        return null;
    }

    /**
     * The methods that declare they return a text, by the method as a call names it.
     *
     * @param  list<TreeMethod>  $methods
     * @return array<string, TreeMethod>
     */
    private static function textMethodsOf(array $methods): array
    {
        $returning = array_values(array_filter($methods, self::returnsText(...)));
        $targets = array_map(static fn (TreeMethod $method): string => $method->target(), $returning);

        return array_combine($targets, $returning);
    }

    /**
     * Whether the method declares it returns a text.
     */
    private static function returnsText(TreeMethod $method): bool
    {
        $type = $method->method->returnType;

        return $type instanceof Identifier && $type->toLowerString() === self::TEXT_TYPE;
    }

    /**
     * Every text parameter of the methods with a blank default, the ones placed last first.
     *
     * @param  list<TreeMethod>  $methods
     * @return list<BlankDefault>
     */
    private static function blankDefaultsOf(array $methods): array
    {
        $defaults = [];

        foreach ($methods as $method) {
            foreach ($method->method->params as $position => $parameter) {
                if (self::isBlankText($parameter)) {
                    $defaults[] = new BlankDefault($method->file, $method->class, $method->className, $method->method, $parameter, $position);
                }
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
     * Whether the parameter is a plain string, given by value, that defaults to a blank string.
     */
    private static function isBlankText(Param $parameter): bool
    {
        $isText = $parameter->type instanceof Identifier && $parameter->type->toLowerString() === self::TEXT_TYPE;
        $isPlain = $parameter->var instanceof Variable && is_string($parameter->var->name) && ! $parameter->variadic && ! $parameter->byRef;

        return $isText && $isPlain && $parameter->default instanceof String_ && BlankStringReader::isBlank($parameter->default);
    }

    /**
     * Makes the text an Option with its reads and calls, and every text parameter a read hands it on to, followed to
     * the end; or notes on the text where the chain is left.
     */
    private function writeOption(BlankDefault $origin): void
    {
        $this->flow->start();

        try {
            $chain = $this->plannedChain([$origin]);
            $edits = $this->plannedArgumentEdits($chain);
        } catch (BlankDefaultLeft $left) {
            $this->reasons[spl_object_id($origin->literal())] = $left->getMessage();

            return;
        }

        self::writeChain($chain, $edits);
    }

    /**
     * Makes each planned parameter and hooked property an Option with its reads, then changes the arguments its calls
     * give it.
     *
     * @param  ValueChain<array{BlankDefault, list<NodeReplacement>, list<FileReplacement>}>  $chain
     * @param  list<ArgumentEdit>  $edits
     * @return void
     */
    private static function writeChain(ValueChain $chain, array $edits): void
    {
        foreach ($chain->properties as [$file, $property]) {
            self::writeProperty($file, $property);
        }

        foreach ($chain->parameters as [$default, $replacements, $foreignReplacements]) {
            self::writeParameter($default);

            foreach ($replacements as $replacement) {
                self::replace($default->file, $replacement);
            }

            foreach ($foreignReplacements as $foreign) {
                self::replace($foreign->file, $foreign->replacement);
            }
        }

        foreach ($edits as $edit) {
            self::editArgument($edit);
        }
    }

    /**
     * The chain the text flows along from the parameters it starts in and the places found since the chain started,
     * with what the reads of each parameter become.
     *
     * @param  list<BlankDefault>  $origins
     * @return ValueChain<array{BlankDefault, list<NodeReplacement>, list<FileReplacement>}>
     *
     * @throws BlankDefaultLeft when a parameter of the chain or a read of one cannot change safely
     */
    private function plannedChain(array $origins): ValueChain
    {
        return $this->flow->chain($origins, $this->plannedParameter(...));
    }

    /**
     * The parameter of the chain with what its reads, and the reads of its property on other objects, become.
     *
     * @param  FlowParameter  $parameter
     * @return array{BlankDefault, list<NodeReplacement>, list<FileReplacement>}
     *
     * @throws BlankDefaultLeft when the parameter or a read of it cannot change safely
     */
    private function plannedParameter(FlowParameter $parameter): array
    {
        $default = BlankDefault::of($parameter);

        $this->assertConvertible($default);

        $finder = new BlankDefaultReadFinder($default->variable(), $this->flow->follow(...));
        $replacements = $finder->replacements();
        $foreignReplacements = $default->isPromoted() ? $this->foreignReadReplacementsOf($default, $finder) : [];

        return [
            $default,
            $replacements,
            $foreignReplacements,
        ];
    }

    /**
     * What every call of the parameters of the chain does with its argument, leaving the ones that hand on the Option
     * of the chain as they are.
     *
     * @param  ValueChain<array{BlankDefault, list<NodeReplacement>, list<FileReplacement>}>  $chain
     * @return list<ArgumentEdit>
     *
     * @throws BlankDefaultLeft
     */
    private function plannedArgumentEdits(ValueChain $chain): array
    {
        $edits = [];

        foreach ($chain->parameters as [$default]) {
            foreach ($this->argumentEditsOf($default) as $edit) {
                if (! $chain->handsOn($edit->argument)) {
                    $edits[] = $edit;
                }
            }
        }

        return $edits;
    }

    /**
     * Makes the hooked property hold an Option of its text.
     */
    private static function writeProperty(TreeFile $file, Property $property): void
    {
        $comment = Option::fromValue($property->getDocComment()?->getText());

        $property->type = OptionNodeBuilder::optionType();

        $property->setDocComment(new Doc(DocumentationComment::withVar(self::OPTION_NAME, self::TEXT_TYPE, $comment)));

        self::linkChildren($property);

        $file->import(Option::class);

        $file->markChanged();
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
        $this->validator->assertDeclaredBody($default);

        $isPresentText = FollowedMethodValidator::hasAttribute($default->parameter->attrGroups, 'Present');

        if ($default->isConstructor() && $isPresentText) {
            throw BlankDefaultLeft::because('a #[Present] text an empty form field may give');
        }

        $this->validator->assertFollowed($default);

        FollowedMethodValidator::assertFreeNames($default->file, [Option::class, None::class]);
    }

    /**
     * What each followed call does with its argument for the text.
     *
     * @param  BlankDefault  $default
     * @return list<ArgumentEdit>
     *
     * @throws BlankDefaultLeft when a call cannot be read
     */
    private function argumentEditsOf(BlankDefault $default): array
    {
        $edits = [];

        foreach ($this->flow->callsOf($default) as [$file, $call]) {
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
        $location = "{$file->path}:{$line}";

        $arguments = array_values($call->args);

        if (array_any($arguments, self::isUnrelatedSpread(...))) {
            throw BlankDefaultLeft::because("called with spread arguments at {$location}");
        }

        $argument = ValueFlowTracer::argumentFor($arguments, $default->parameter, $default->position);

        if ($argument === null && $call->isPartialFunctionApplication()) {
            throw BlankDefaultLeft::because("passed on as a callable at {$location}");
        }

        if ($argument === null) {
            return null;
        }

        if ($argument->unpack) {
            return new ArgumentEdit($file, $argument, ArgumentChange::Unspread);
        }

        if (BlankStringReader::isBlank($argument->value)) {
            return self::blankArgumentEditOf($file, $arguments, $argument, $default->takesNoneDefault());
        }

        if (self::isSureText($argument->value)) {
            FollowedMethodValidator::assertFreeNames($file, [Some::class]);

            return new ArgumentEdit($file, $argument, ArgumentChange::WrappedInSome);
        }

        FollowedMethodValidator::assertFreeNames($file, [Option::class]);

        return new ArgumentEdit($file, $argument, ArgumentChange::TakenFromText);
    }

    /**
     * Whether the argument spreads something other than an Option parameter of the method it is written in, which
     * gives at most one value.
     */
    private static function isUnrelatedSpread(Node $argument): bool
    {
        return $argument instanceof Arg && $argument->unpack && ! self::readsOptionParameter($argument->value);
    }

    /**
     * Whether the value reads a parameter of the function it is written in that is declared an Option.
     */
    private static function readsOptionParameter(Expr $value): bool
    {
        if (! $value instanceof Variable || ! is_string($value->name)) {
            return false;
        }

        $function = $value->getAttribute('parent');

        while ($function !== null && ! $function instanceof FunctionLike) {
            $function = $function->getAttribute('parent');
        }

        foreach ($function?->getParams() ?? [] as $parameter) {
            $isSameName = $parameter->var instanceof Variable && $parameter->var->name === $value->name;

            if ($isSameName) {
                return $parameter->type instanceof Name && $parameter->type->getLast() === 'Option';
            }
        }

        return false;
    }

    /**
     * A blank argument is left out, or is new None() where a later argument keeps its place.
     *
     * @param  TreeFile  $file
     * @param  list<Node>  $arguments  the call's arguments, placeholders included
     * @param  Arg  $argument
     * @param  bool  $takesNoneDefault  whether the parameter defaults to new None(), so a blank argument may go
     * @return ArgumentEdit
     *
     * @throws BlankDefaultLeft
     */
    private static function blankArgumentEditOf(TreeFile $file, array $arguments, Arg $argument, bool $takesNoneDefault): ArgumentEdit
    {
        if ($takesNoneDefault && ! self::hasLaterPlacedArgument($arguments, $argument)) {
            return new ArgumentEdit($file, $argument, ArgumentChange::Dropped);
        }

        FollowedMethodValidator::assertFreeNames($file, [None::class]);

        return new ArgumentEdit($file, $argument, ArgumentChange::ReplacedByNone);
    }

    /**
     * Whether an argument or a placeholder given by its place follows the argument, which then keeps its place.
     *
     * @param  list<Node>  $arguments  the call's arguments, placeholders included
     * @param  Arg  $argument
     * @return bool
     */
    private static function hasLaterPlacedArgument(array $arguments, Arg $argument): bool
    {
        if ($argument->name !== null) {
            return false;
        }

        $next = (int) array_search($argument, $arguments, true) + 1;

        return array_any(array_slice($arguments, $next), self::isPlaced(...));
    }

    /**
     * Whether the argument or placeholder stands by its place, not by a name.
     */
    private static function isPlaced(Node $argument): bool
    {
        return ! $argument instanceof Arg || $argument->name === null;
    }

    /**
     * Whether the value is a text that always has something in it: a literal, a text with words between its values,
     * a joined text with such a piece, a class name, or a text looked up in the language files.
     */
    private static function isSureText(Expr $value): bool
    {
        return match (true) {
            $value instanceof String_ => ! BlankStringReader::isBlank($value),
            $value instanceof InterpolatedString => array_any($value->parts, static fn (Node $textNode): bool => $textNode instanceof InterpolatedStringPart),
            $value instanceof Concat => self::isSureText($value->left) || self::isSureText($value->right),
            $value instanceof ClassConstFetch => $value->name instanceof Identifier && $value->name->toLowerString() === 'class',
            $value instanceof FuncCall => $value->name instanceof Name && $value->name->toLowerString() === '__',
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

        $takesNone = $default->takesNoneDefault();

        $parameter->type = OptionNodeBuilder::optionType();
        $parameter->default = $takesNone ? OptionNodeBuilder::none() : null;

        self::linkChildren($parameter);

        $default->method->setDocComment(new Doc($comment));

        $file->import(Option::class);

        if ($takesNone) {
            $file->import(None::class);
        }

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
        } elseif ($edit->change->is(ArgumentChange::Unspread)) {
            $argument->unpack = false;
        } elseif ($edit->change->is(ArgumentChange::WrappedInSome)) {
            $argument->value = OptionNodeBuilder::some($argument->value);

            $file->import(Some::class);
        } else {
            $argument->value = OptionNodeBuilder::fromText($argument->value);

            $file->import(Option::class);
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
        $planner = new BlankReturnPlanner($this->calls, $this->validator, $this->textMethods, $this->flow->follow(...));

        foreach ($this->textMethods as $method) {
            if ($planner->isConverted($method) || ! BlankReturnPlanner::hasBlankReturn($method)) {
                continue;
            }

            $this->flow->start();

            try {
                $plan = $planner->planOf($method);
                $chain = $this->plannedChain([]);
                $edits = $this->plannedArgumentEdits($chain);
            } catch (BlankDefaultLeft $left) {
                $this->noteReturnsLeft($method, $left);

                continue;
            }

            self::writeReturnPlan($plan);

            $planner->markWritten($plan);

            self::writeChain($chain, $edits);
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
        $new = OptionNodeBuilder::optionOf($assignment->expr);

        if (! BlankTextVariable::isLocalStatement($assignment) || OptionNodeBuilder::leavesBlank($new)) {
            return;
        }

        $this->flow->start();

        try {
            $variable = BlankTextVariable::ofLocal($assignment);

            FollowedMethodValidator::assertFreeNames($file, OptionNodeBuilder::CLASSES);

            $replacements = new BlankDefaultReadFinder($variable, $this->flow->follow(...))->replacements();
            $chain = $this->plannedChain([]);
            $edits = $this->plannedArgumentEdits($chain);
        } catch (BlankDefaultLeft $left) {
            $this->noteLeft($assignment->expr, $left);

            return;
        }

        self::replace($file, new NodeReplacement($assignment->expr, $new));

        $file->importAll(OptionNodeBuilder::classesIn($new));

        foreach ($replacements as $replacement) {
            self::replace($file, $replacement);
        }

        self::writeChain($chain, $edits);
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
        $new = BlankComparison::questionOf($subject->var, $comparison);

        self::replace($file, new NodeReplacement($comparison, $new));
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
        $new = BlankComparison::questionOf($option, $comparison);

        self::replace($file, new NodeReplacement($comparison, $new));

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
                $new = OptionNodeBuilder::fromText($call->getArgs()[0]->value);

                self::replace($file, new NodeReplacement($call, $new));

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
     * Whether the node compares getOrElse('') of an Option for being identical or not.
     */
    private static function isOrElseValueComparison(BinaryOp $comparison): bool
    {
        $isTest = $comparison instanceof BinaryOp\Identical || $comparison instanceof BinaryOp\NotIdentical;

        return $isTest && (self::isBlankOrElse($comparison->left) || self::isBlankOrElse($comparison->right));
    }

    /**
     * Whether the node reads an Option's value with a blank string when it is empty.
     *
     * @param  Expr  $node
     * @return bool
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
        $secondOption = self::isBlankOrElse($other) ? $other->var : OptionNodeBuilder::fromText($other);
        $question = new MethodCall($option->var, new Identifier('isSameAs'), [new Arg($secondOption)]);
        $new = $comparison instanceof BinaryOp\NotIdentical ? new BooleanNot($question) : $question;

        self::replace($file, new NodeReplacement($comparison, $new));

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
                $new = new StaticCall(new Name('MatchRemover'), 'remove', [$arguments[0], $arguments[2]]);

                self::replace($file, new NodeReplacement($cast, $new));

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
            $new = new Assign(new ArrayDimFetch(new Variable("{$name}Pieces")), $append->expr);

            self::replace($file, new NodeReplacement($append, $new));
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
     * @param  Node  $node
     * @param  string  $name
     * @param  Variable  $started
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
     * @param  int  $end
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
            FollowedMethodValidator::assertFreeNames($file, [Str::class]);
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
        $new = new StaticCall($class, self::REMOVE, $removeArguments);

        self::replace($file, new NodeReplacement($replace, $new));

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
                if ($blank->position->is(BlankStringPosition::ImplodeGlue)) {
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
     * Prints every blank string left in the code the rule judges, with what a user does about it.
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
     * What a user does with a blank string the tool did not look at as a default: a text built up from it, or what its
     * place asks for.
     */
    private static function reasonOf(BlankString $blank): string
    {
        if (self::isAccumulator($blank->literal)) {
            return self::ACCUMULATOR_REASON;
        }

        return self::REASONS[$blank->position->value];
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
                        'a text read outside a check, one a call gives as a variable, a public method of a class that may be extended, an accumulator, a property and a #[Present] text of a value class are left, and a value class text nothing reads becomes an Option',
                        new BlankStringWriter(),
                        [
                            'tests/Fixtures/RefactorTools/BlankStrings/Cabinet.php',
                            'tests/Fixtures/RefactorTools/BlankStrings/CabinetData.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a match on a text that becomes an Option asks the Option for each value, and a missing text reaches the default arm',
                        new BlankStringWriter(),
                        [
                            'tests/Fixtures/RefactorTools/BlankStrings/Switchboard.php',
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
