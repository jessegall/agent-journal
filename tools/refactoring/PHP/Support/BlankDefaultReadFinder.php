<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\Option;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\ClosureUse;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Exit_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\List_;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\MatchArm;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\PropertyHook;
use PhpParser\Node\StaticVar;
use PhpParser\Node\Stmt\Break_;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Continue_;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Global_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\Node\Stmt\Unset_;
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
     * The makers of an Option of one value, which an Option of it stands in for.
     */
    private const array OPTION_MAKERS = [
        'fromValue',
        'fromText',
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
     * @param  BlankTextVariable  $variable
     * @param  \Closure(Node): bool|null  $followHandOn  whether an argument or a keyed array item hands the text on to
     *                                                   a parameter the caller follows, which takes the Option as it is
     */
    public function __construct(
        private BlankTextVariable $variable,
        private \Closure|null $followHandOn = null,
    ) {}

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
        $method = $this->variable->method;

        /** @var list<Expr> $reads */
        $reads = TreeFile::findIn($method->stmts ?? [], $this->isLocalVariable(...));

        if (! $this->variable->isPromoted()) {
            return $reads;
        }

        $this->assertNoTraits();

        $this->assertNoForeignPropertyReads();

        /** @var list<Expr> $propertyReads */
        $propertyReads = TreeFile::findIn($this->variable->class->stmts, $this->isObjectProperty(...));

        return [
            ...$reads,
            ...$propertyReads,
        ];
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

        if ($this->variable->isDefinition($read)) {
            return null;
        }

        if ($parentOld instanceof ClosureUse) {
            self::assertTakenByValue($parentOld, $line);

            return null;
        }

        if ($this->isWritten($read, $parentOld)) {
            throw BlankDefaultLeft::because("written at line {$line}");
        }

        if ($parentOld instanceof BinaryOp && BlankComparison::subjectOf($parentOld) === $read) {
            return new NodeReplacement($parentOld, BlankComparison::questionOf($read, $parentOld));
        }

        if ($parentOld instanceof Arg && $this->isBlankFallback($parentOld)) {
            return new NodeReplacement($parentOld->getAttribute('parent'), $read);
        }

        if ($this->isGuarded($read)) {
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
     * Whether the read is the variable or the property that is assigned, referenced or bound: by a loop, a list, an
     * unset, a static or global statement or a catch.
     */
    private function isWritten(Expr $read, Node|null $parent): bool
    {
        $isAssigned = ($parent instanceof Assign || $parent instanceof AssignOp) && $parent->var === $read;

        $isBound = $parent instanceof AssignRef || $parent instanceof Foreach_ || $parent instanceof Unset_
            || $parent instanceof StaticVar || $parent instanceof Global_ || $parent instanceof Catch_;

        return $isAssigned || $isBound || ($parent instanceof ArrayItem && self::isDestructured($parent));
    }

    /**
     * Whether the item stands in a list that a value is taken apart into, by an assignment or a loop.
     */
    private static function isDestructured(ArrayItem $item): bool
    {
        $list = $item;
        $parent = $item->getAttribute('parent');

        while ($parent instanceof Array_ || $parent instanceof List_ || $parent instanceof ArrayItem) {
            $list = $parent;
            $parent = $parent->getAttribute('parent');
        }

        $isAssignedList = $parent instanceof Assign && $parent->var === $list;

        return $isAssignedList || ($parent instanceof Foreach_ && $parent->expr !== $list);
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
     * Whether the call makes an Option of the one argument, through fromValue or fromText, which the Option it now is
     * stands in for.
     */
    private static function createsOptionOf(StaticCall $call, Arg $argument): bool
    {
        $isOptionMethod = $call->name instanceof Identifier && in_array($call->name->toString(), self::OPTION_MAKERS, true);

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
     * Whether a comparison that holds only when the text has something in it guards the read: its branch, the right
     * side of its && or ||, or the statements after an if that leaves when the text is blank.
     */
    private function isGuarded(Expr $read): bool
    {
        $child = $read;
        $node = $read->getAttribute('parent');

        while ($node instanceof Node) {
            if ($this->guardsBranch($node, $child) || $this->guardsAfterExit($node, $child)) {
                return true;
            }

            if ($node instanceof ClassMethod) {
                return false;
            }

            $child = $node;
            $node = $node->getAttribute('parent');
        }

        return false;
    }

    /**
     * Whether the node runs its child only when the text has something in it.
     */
    private function guardsBranch(Node $node, Node $child): bool
    {
        return match (true) {
            $node instanceof If_ => $this->guardsIfBranch($node, $child),
            $node instanceof ElseIf_ => in_array($child, $node->stmts, true) && $this->isDefinedWhenTrue($node->cond),
            $node instanceof Ternary => $this->guardsTernaryBranch($node, $child),
            $node instanceof BooleanAnd => $child === $node->right && $this->isDefinedWhenTrue($node->left),
            $node instanceof BooleanOr => $child === $node->right && $this->isDefinedWhenFalse($node->left),
            default => false,
        };
    }

    /**
     * Whether the child is the if's own branch of a condition that holds only for a text, or a later branch of one that
     * fails for every text.
     */
    private function guardsIfBranch(If_ $if, Node $child): bool
    {
        if (in_array($child, $if->stmts, true)) {
            return $this->isDefinedWhenTrue($if->cond);
        }

        $isLaterBranch = $child === $if->else || in_array($child, $if->elseifs, true);

        return $isLaterBranch && $this->isDefinedWhenFalse($if->cond);
    }

    /**
     * Whether the child is the branch of the ternary that runs only for a text.
     */
    private function guardsTernaryBranch(Ternary $ternary, Node $child): bool
    {
        if ($ternary->if !== null && $child === $ternary->if) {
            return $this->isDefinedWhenTrue($ternary->cond);
        }

        return $child === $ternary->else && $this->isDefinedWhenFalse($ternary->cond);
    }

    /**
     * Whether an if before the child, in the same statements, leaves when the text is blank.
     */
    private function guardsAfterExit(Node $node, Node $child): bool
    {
        $statements = property_exists($node, 'stmts') && is_array($node->stmts) ? array_values($node->stmts) : [];
        $position = array_search($child, $statements, true);

        if ($position === false) {
            return false;
        }

        $previousStatements = array_slice($statements, 0, $position);

        return array_any($previousStatements, $this->isExitGuard(...));
    }

    /**
     * Whether the statement is an if without other branches that leaves when the text is blank.
     */
    private function isExitGuard(Node $statement): bool
    {
        $isLoneIf = $statement instanceof If_ && $statement->elseifs === [] && $statement->else === null;

        return $isLoneIf && self::leaves($statement->stmts) && $this->isDefinedWhenFalse($statement->cond);
    }

    /**
     * Whether the statements end in a return, a throw, an exit, a break or a continue.
     *
     * @param  array<Node>  $statements
     * @return bool
     */
    private static function leaves(array $statements): bool
    {
        $last = end($statements);
        $isLeavingExpression = $last instanceof Expression && ($last->expr instanceof Throw_ || $last->expr instanceof Exit_);

        return $isLeavingExpression || $last instanceof Return_ || $last instanceof Continue_ || $last instanceof Break_;
    }

    /**
     * Whether the condition holds only when the text has something in it.
     */
    private function isDefinedWhenTrue(Expr $condition): bool
    {
        return match (true) {
            $condition instanceof BooleanAnd => $this->isDefinedWhenTrue($condition->left) || $this->isDefinedWhenTrue($condition->right),
            $condition instanceof BooleanNot => $this->isDefinedWhenFalse($condition->expr),
            $condition instanceof BinaryOp => $this->isBlankTest($condition, BlankComparison::DEFINED_TESTS),
            default => false,
        };
    }

    /**
     * Whether the condition fails only when the text has something in it.
     */
    private function isDefinedWhenFalse(Expr $condition): bool
    {
        return match (true) {
            $condition instanceof BooleanOr => $this->isDefinedWhenFalse($condition->left) || $this->isDefinedWhenFalse($condition->right),
            $condition instanceof BooleanNot => $this->isDefinedWhenTrue($condition->expr),
            $condition instanceof BinaryOp => $this->isBlankTest($condition, BlankComparison::EMPTY_TESTS),
            default => false,
        };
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

        return BlankComparison::isOneOf($comparison, $tests) && $subject !== null && $this->isText($subject);
    }

    /**
     * Whether the expression reads the text: its variable in the method, or the promoted property on $this.
     */
    private function isText(Expr $expression): bool
    {
        return $this->isLocalVariable($expression) || ($this->variable->isPromoted() && $this->isObjectProperty($expression));
    }

    /**
     * Whether the node is the parameter's variable in the method's own scope, not one of a closure that neither takes
     * it along nor shadows it, of a function or of a class inside it.
     */
    private function isLocalVariable(Node $node): bool
    {
        if (! $node instanceof Variable || $node->name !== $this->variable->name()) {
            return false;
        }

        $scope = $node->getAttribute('parent');

        while ($scope instanceof Node && $scope !== $this->variable->method) {
            if ($this->hidesVariable($scope, $node)) {
                return false;
            }

            $scope = $scope->getAttribute('parent');
        }

        return $scope === $this->variable->method;
    }

    /**
     * Whether the scope holds a variable of the same name that is not the parameter: a class or a function inside the
     * method, a closure or arrow function with a parameter of that name, or a closure that does not take it along.
     */
    private function hidesVariable(Node $scope, Variable $variable): bool
    {
        if ($scope instanceof ClassLike || $scope instanceof Function_) {
            return true;
        }

        $isFunction = $scope instanceof Closure || $scope instanceof ArrowFunction;

        if ($isFunction && $this->shadows($scope)) {
            return true;
        }

        return $scope instanceof Closure && ! $this->takesAlong($scope, $variable);
    }

    /**
     * Whether the closure or arrow function has a parameter of the text's name.
     */
    private function shadows(Closure|ArrowFunction $function): bool
    {
        return array_any($function->params, $this->isNamedParameter(...));
    }

    /**
     * Whether the parameter has the text's name.
     */
    private function isNamedParameter(Param $parameter): bool
    {
        return $parameter->var instanceof Variable && $parameter->var->name === $this->variable->name();
    }

    /**
     * Whether the closure takes the text along, or the variable is the one its use clause names.
     */
    private function takesAlong(Closure $closure, Variable $variable): bool
    {
        foreach ($closure->uses as $use) {
            if ($use->var === $variable || $use->var->name === $this->variable->name()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the node reads the promoted property on $this of the class itself, not of a class inside it.
     */
    private function isObjectProperty(Node $node): bool
    {
        $isFetch = $node instanceof PropertyFetch || $node instanceof NullsafePropertyFetch;

        if (! $isFetch || ! $node->name instanceof Identifier || $node->name->toString() !== $this->variable->name()) {
            return false;
        }

        return $node->var instanceof Variable && $node->var->name === 'this' && TreeMethod::classOf($node) === $this->variable->class;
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

        return $node->name->toString() === $this->variable->name() && ! $this->isObjectProperty($node);
    }
}
