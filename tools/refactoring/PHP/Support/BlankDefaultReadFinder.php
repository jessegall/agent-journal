<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\Option;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\ClosureUse;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\MatchArm;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\PropertyHook;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Support\BlankStringReader;
use Tools\Refactoring\PHP\Support\Exceptions\BlankDefaultLeft;

/**
 * Finds every read of a text that may be blank, a parameter or a local, and what each read becomes once the text is an
 * Option: a comparison with a blank string asks the Option, Option::fromValue of it with a blank string is the Option
 * itself, and a read that such a comparison guards takes the text out. Any other read leaves the text for a hand fix.
 */
final readonly class BlankDefaultReadFinder
{
    /**
     * The Option classes whose fromValue a read may be handed to.
     */
    private const array OPTION_CLASSES = [
        Option::class,
        'PhpOption\Option',
    ];

    /**
     * The functions that read a method's variables by their names.
     */
    private const array NAME_READS = [
        'compact',
        'extract',
        'get_defined_vars',
        'func_get_args',
        'func_get_arg',
    ];

    /**
     * The reads of the text in its class.
     */
    private VariableReadFinder $finder;

    /**
     * Whether a comparison with a blank string guards a read.
     */
    private PresenceGuardReader $guards;

    /**
     * @param  TreeVariable  $variable
     * @param  \Closure(Node): bool|null  $followHandOn  whether an argument or a keyed array item hands the text on to
     *                                                   a parameter the caller follows, which takes the Option as it is
     */
    public function __construct(
        private TreeVariable $variable,
        private \Closure|null $followHandOn = null,
    ) {
        $this->finder = new VariableReadFinder($variable);

        $this->guards = new PresenceGuardReader(
            fn (BinaryOp $test): bool => $this->isBlankTest($test, BlankComparison::DEFINED_TESTS),
            fn (BinaryOp $test): bool => $this->isBlankTest($test, BlankComparison::EMPTY_TESTS),
        );
    }

    /**
     * What each read of the text becomes once it is an Option.
     *
     * @return list<NodeReplacement>
     *
     * @throws BlankDefaultLeft when a read cannot be rewritten safely
     */
    public function replacements(): array
    {
        $this->assertNoNameReads();

        $replacements = [];

        foreach ($this->reads() as $read) {
            $replacement = $this->replacementOf($read);

            if ($replacement !== null) {
                $replacements[] = $replacement;
            }
        }

        return $replacements;
    }

    /**
     * What a read of the promoted property on an object of its class, written outside the class, becomes once it is an
     * Option; none for one that hands the Option on as it is.
     *
     * @param  PropertyFetch|NullsafePropertyFetch  $read
     * @return NodeReplacement|null
     *
     * @throws BlankDefaultLeft when the read cannot be rewritten safely
     */
    public function replacementOfRead(PropertyFetch|NullsafePropertyFetch $read): NodeReplacement|null
    {
        return $this->replacementOf($read);
    }

    /**
     * Every read of the text: its variable in the method and, for a promoted property, the property on $this in every
     * method of the class.
     *
     * @return list<Expr>
     */
    private function reads(): array
    {
        if ($this->variable->isPromoted()) {
            $this->assertNoTraits();

            $this->assertNoForeignPropertyReads();
        }

        return $this->finder->reads();
    }

    /**
     * What the read becomes, none for a closure that only takes the text along.
     *
     * @param  Expr  $read
     * @return NodeReplacement|null
     *
     * @throws BlankDefaultLeft
     */
    private function replacementOf(Expr $read): NodeReplacement|null
    {
        $parentOld = $read->getAttribute('parent');
        $line = $read->getStartLine();

        if ($parentOld instanceof ClosureUse) {
            self::assertTakenByValue($parentOld, $line);

            return null;
        }

        if (VariableReadFinder::isWritten($read, $parentOld)) {
            throw BlankDefaultLeft::because("written at line {$line}");
        }

        if ($parentOld instanceof BinaryOp && BlankComparison::subjectOf($parentOld) === $read) {
            return new NodeReplacement($parentOld, BlankComparison::questionOf($read, $parentOld));
        }

        if ($parentOld instanceof Arg && $this->isBlankFallback($parentOld)) {
            return new NodeReplacement($parentOld->getAttribute('parent'), $read);
        }

        if ($this->guards->isGuarded($read)) {
            return new NodeReplacement($read, new MethodCall($read, new Identifier('get')));
        }

        if ($parentOld instanceof Match_ && $parentOld->cond === $read && self::matchesValues($parentOld)) {
            return new NodeReplacement($parentOld, self::optionMatchOf($read, $parentOld));
        }

        $callOld = $parentOld instanceof Arg ? $parentOld->getAttribute('parent') : null;

        if ($callOld instanceof StaticCall && self::createsOptionOf($callOld, $parentOld)) {
            return new NodeReplacement($callOld, $read);
        }

        $isHandOn = $parentOld instanceof Arg || $parentOld instanceof ArrayItem || $parentOld instanceof PropertyHook;
        $isFollowed = $isHandOn && $this->followHandOn !== null && ($this->followHandOn)($parentOld);

        if ($isFollowed || ($parentOld instanceof Arg && $this->isHandedToOption($parentOld))) {
            return null;
        }

        throw BlankDefaultLeft::because("read as a text at line {$line}, outside a check that it is there");
    }

    /**
     * Whether every arm of the match but the default compares its subject with values that are no blank string.
     */
    private static function matchesValues(Match_ $match): bool
    {
        foreach ($match->arms as $arm) {
            if (array_any($arm->conds ?? [], BlankStringReader::isBlank(...))) {
                return false;
            }
        }

        return true;
    }

    /**
     * The match on the Option in place of the match on the text: each arm asks whether the Option holds its value, so
     * an Option that holds nothing reaches the default arm, as a blank text did.
     */
    private static function optionMatchOf(Expr $read, Match_ $match): Match_
    {
        $arms = array_map(self::optionArmOf($read, ?), $match->arms);

        return new Match_(new ConstFetch(new Name('true')), $arms);
    }

    /**
     * The arm with each of its values asked of the Option, the default arm as it is.
     */
    private static function optionArmOf(Expr $read, MatchArm $arm): MatchArm
    {
        $conds = $arm->conds === null ? null : array_map(self::conditionCallOf($read, ?), $arm->conds);

        return new MatchArm($conds, $arm->body);
    }

    /**
     * Whether the Option holds the value: $option->select($value)->isDefined().
     */
    private static function conditionCallOf(Expr $read, Expr $value): MethodCall
    {
        $selected = new MethodCall(clone $read, new Identifier('select'), [new Arg($value)]);

        return new MethodCall($selected, new Identifier('isDefined'));
    }

    /**
     * Whether the argument fills an Option parameter of a method of the text's own class, called through new self, new
     * static, self:: or static::, so the Option is handed on as it is.
     */
    private function isHandedToOption(Arg $argument): bool
    {
        $call = $argument->getAttribute('parent');

        $isSelfCall = ($call instanceof New_ || $call instanceof StaticCall)
            && $call->class instanceof Name
            && in_array($call->class->toLowerString(), ['self', 'static'], true);

        if (! $isSelfCall) {
            return false;
        }

        $methodName = $call instanceof New_ ? '__construct' : self::calledNameOf($call);
        $method = $this->variable->class->getMethod($methodName);

        if ($method === null) {
            return false;
        }

        $parameter = self::parameterFilledBy($method, $call->args, $argument);

        return $parameter !== null && self::isOptionTyped($parameter);
    }

    /**
     * The name of the method a static call names, or a name no method has when it is worked out.
     */
    private static function calledNameOf(StaticCall $call): string
    {
        if ($call->name instanceof Identifier) {
            return $call->name->toString();
        }

        return '{}';
    }

    /**
     * The parameter of the method the argument fills: by its name when it is named, else by its place.
     *
     * @param  ClassMethod  $method
     * @param  array<Arg|Node\ArgPlaceholder|Node\VariadicPlaceholder>  $arguments
     * @param  Arg  $argument
     * @return Param|null
     */
    private static function parameterFilledBy(ClassMethod $method, array $arguments, Arg $argument): Param|null
    {
        if ($argument->name !== null) {
            foreach ($method->params as $parameter) {
                if ($parameter->var instanceof Variable && $parameter->var->name === $argument->name->toString()) {
                    return $parameter;
                }
            }

            return null;
        }

        $position = array_search($argument, $arguments, true);

        if (is_int($position)) {
            return $method->params[$position] ?? null;
        }

        return null;
    }

    /**
     * Whether the parameter is declared an Option.
     */
    private static function isOptionTyped(Param $parameter): bool
    {
        return $parameter->type instanceof Name && $parameter->type->getLast() === 'Option';
    }

    /**
     * Refuses a closure that takes the text along by reference, as it may change it.
     *
     * @param  ClosureUse  $use
     * @param  int  $line
     * @return void
     *
     * @throws BlankDefaultLeft
     */
    private static function assertTakenByValue(ClosureUse $use, int $line): void
    {
        if ($use->byRef) {
            throw BlankDefaultLeft::because("taken by reference at line {$line}");
        }
    }

    /**
     * Whether the argument is the first of Option::fromValue with a blank string as the value that means none.
     */
    private function isBlankFallback(Arg $argument): bool
    {
        $call = $argument->getAttribute('parent');

        if (! $call instanceof StaticCall || ! $call->name instanceof Identifier || $call->name->toString() !== 'fromValue') {
            return false;
        }

        $arguments = $call->args;
        $isTwoPlain = count($arguments) === 2 && $arguments[0] === $argument && $arguments[1] instanceof Arg;

        return $isTwoPlain && self::isOptionClass($call->class) && BlankStringReader::isBlank($arguments[1]->value);
    }

    /**
     * Whether the call makes an Option of the one argument, through fromValue, which the Option it now is stands in for.
     */
    private static function createsOptionOf(StaticCall $call, Arg $argument): bool
    {
        $isOptionMethod = $call->name instanceof Identifier && $call->name->toString() === 'fromValue';

        return $isOptionMethod && $call->args === [$argument] && ! $argument->unpack && self::isOptionClass($call->class);
    }

    /**
     * Whether the name is the class of an Option.
     */
    private static function isOptionClass(Name|Expr $class): bool
    {
        return $class instanceof Name && in_array($class->getAttribute('resolvedName', $class)->toString(), self::OPTION_CLASSES, true);
    }

    /**
     * Whether the comparison, of one of the kinds, compares the text with a blank string.
     *
     * @param  BinaryOp  $comparison
     * @param  list<class-string<BinaryOp>>  $tests
     * @return bool
     */
    private function isBlankTest(BinaryOp $comparison, array $tests): bool
    {
        $subject = BlankComparison::subjectOf($comparison);

        return BlankComparison::isOneOf($comparison, $tests) && $subject !== null && $this->finder->isRead($subject);
    }

    /**
     * Refuses a method that reads its variables by their names, as compact() does.
     *
     * @throws BlankDefaultLeft
     */
    private function assertNoNameReads(): void
    {
        $nameReads = TreeFile::findIn($this->variable->method->stmts ?? [], self::isNameRead(...));

        if ($nameReads === []) {
            return;
        }

        $line = $nameReads[0]->getStartLine();

        throw BlankDefaultLeft::because("its method reads variables by name at line {$line}");
    }

    /**
     * Whether the node reads variables by their names: a call such as compact(), or a variable named by a value.
     */
    private static function isNameRead(Node $node): bool
    {
        $isNameCall = $node instanceof FuncCall && $node->name instanceof Name && in_array($node->name->toLowerString(), self::NAME_READS, true);

        return $isNameCall || ($node instanceof Variable && ! is_string($node->name));
    }

    /**
     * Refuses a class that uses a trait, whose methods may read the property.
     *
     * @throws BlankDefaultLeft
     */
    private function assertNoTraits(): void
    {
        $traitUses = array_filter($this->variable->class->stmts, static fn (Node $statement): bool => $statement instanceof TraitUse);

        if ($traitUses !== []) {
            throw BlankDefaultLeft::because('its class uses a trait, which may read the property');
        }
    }

    /**
     * Refuses a class that reads a property of that name on another object, or a property by a computed name.
     *
     * @throws BlankDefaultLeft
     */
    private function assertNoForeignPropertyReads(): void
    {
        $foreign = TreeFile::findIn($this->variable->class->stmts, $this->isForeignPropertyRead(...));

        if ($foreign === []) {
            return;
        }

        $line = $foreign[0]->getStartLine();

        throw BlankDefaultLeft::because("a property is read on another object or by a computed name at line {$line}");
    }

    /**
     * Whether the node reads a property of the text's name on an object other than $this, or a property by a name
     * worked out when it runs.
     */
    private function isForeignPropertyRead(Node $node): bool
    {
        $isFetch = $node instanceof PropertyFetch || $node instanceof NullsafePropertyFetch;

        if (! $isFetch) {
            return false;
        }

        if (! $node->name instanceof Identifier) {
            return true;
        }

        return $node->name->toString() === $this->variable->name() && ! $this->finder->isObjectProperty($node);
    }
}
