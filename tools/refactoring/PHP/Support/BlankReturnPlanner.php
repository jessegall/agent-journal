<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\PropertyHook;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Support\CallTargetReader;
use Tools\Refactoring\PHP\Support\Exceptions\BlankDefaultLeft;

/**
 * Plans how a method that returns a text that may be blank returns an Option of it instead, with every place that reads
 * it: a comparison with a blank string asks the Option, a local that keeps it is read as an Option, and a method that
 * only returns it returns the Option too, up to a fixed depth. A method it returns that does the same joins the plan.
 */
final class BlankReturnPlanner
{
    /**
     * The most methods a text is handed back through on its way from the method that makes it.
     */
    private const int CARRY_DEPTH = 3;

    /**
     * The methods of the plan being made, by the method as a call names it.
     *
     * @var array<string, TreeMethod>
     */
    private array $planned = [];

    /**
     * The returned values of the plan being made, each with the Option it becomes.
     *
     * @var list<FileReplacement>
     */
    private array $returns = [];

    /**
     * The places of the plan being made that read what its methods return.
     *
     * @var list<FileReplacement>
     */
    private array $reads = [];

    /**
     * The methods earlier plans made return an Option, by the method as a call names it.
     *
     * @var array<string, true>
     */
    private array $converted = [];

    /**
     * @param  MethodCallIndex  $calls
     * @param  FollowedMethodValidator  $validator
     * @param  array<string, TreeMethod>  $methods  every method that returns a text, by the method as a call names it
     * @param  \Closure(Node): bool  $followHandOn  whether an argument or a keyed array item hands the text on to a
     *                                              parameter the caller follows, which takes the Option as it is
     */
    public function __construct(
        private readonly MethodCallIndex $calls,
        private readonly FollowedMethodValidator $validator,
        private readonly array $methods,
        private readonly \Closure $followHandOn,
    ) {}

    /**
     * What changes when the method returns an Option of its text, and the methods that change with it.
     *
     * @param  TreeMethod  $method
     * @return BlankReturnPlan
     *
     * @throws BlankDefaultLeft when a method of the plan or a place that reads one cannot change safely
     */
    public function planOf(TreeMethod $method): BlankReturnPlan
    {
        $this->planned = [];
        $this->returns = [];
        $this->reads = [];

        $this->add($method, 0);

        return new BlankReturnPlan(array_values($this->planned), $this->returns, $this->reads);
    }

    /**
     * Notes the methods of the plan as returning an Option, once the plan is written.
     */
    public function markWritten(BlankReturnPlan $plan): void
    {
        foreach ($plan->methods as $method) {
            $this->converted[$method->target()] = true;
        }
    }

    /**
     * Whether an earlier plan made the method return an Option.
     */
    public function isConverted(TreeMethod $method): bool
    {
        return isset($this->converted[$method->target()]);
    }

    /**
     * Whether a value the method returns gives a blank string where its text is missing.
     */
    public static function hasBlankReturn(TreeMethod $method): bool
    {
        foreach (self::returnsOf($method->method) as $return) {
            if ($return->expr !== null && OptionNodeBuilder::hasBlankFallback($return->expr)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Every return of the method's own body, not of a closure or a function inside it.
     *
     * @param  ClassMethod  $method
     * @return list<Return_>
     */
    public static function returnsOf(ClassMethod $method): array
    {
        /**
         * @var list<Return_> $returns
         */
        $returns = TreeFile::findIn($method->stmts ?? [], self::isReturnOfMethod(?, $method));

        return $returns;
    }

    /**
     * Adds the method to the plan with its returned values and the places that call it.
     *
     * @param  TreeMethod  $method
     * @param  int  $depth
     *
     * @throws BlankDefaultLeft
     */
    private function add(TreeMethod $method, int $depth): void
    {
        $target = $method->target();

        if (isset($this->planned[$target]) || isset($this->converted[$target])) {
            return;
        }

        if ($depth > self::CARRY_DEPTH) {
            throw BlankDefaultLeft::because("its text is handed back through more methods than the tool follows, up to {$target}");
        }

        $this->planned[$target] = $method;

        $this->validator->assertDeclaredBody($method);

        $this->validator->assertFollowed($method);

        FollowedMethodValidator::assertFreeNames($method->file, OptionNodeBuilder::CLASSES);

        foreach (self::returnsOf($method->method) as $return) {
            $this->planReturn($method, $return, $depth);
        }

        foreach ($this->calls->callsOf($target) as [$file, $call]) {
            $this->planCall($file, $call, $depth);
        }
    }

    /**
     * Plans the Option a returned value becomes, or adds the method it returns the text of when that one returns an
     * Option too.
     *
     * @param  TreeMethod  $method
     * @param  Return_  $return
     * @param  int  $depth
     *
     * @throws BlankDefaultLeft
     */
    private function planReturn(TreeMethod $method, Return_ $return, int $depth): void
    {
        /**
         * @var Expr $old
         */
        $old = $return->expr;
        $called = $this->optionMethodCalledBy($old);

        if ($called !== null) {
            $this->add($called, $depth);

            return;
        }

        $new = OptionNodeBuilder::optionOf($old);

        if (OptionNodeBuilder::leavesBlank($new)) {
            $line = $return->getStartLine();

            throw BlankDefaultLeft::because("{$method->target()} returns a text whose blank fallback the tool cannot make an Option at line {$line}");
        }

        $this->returns[] = new FileReplacement($method->file, new NodeReplacement($old, $new));
    }

    /**
     * The method the value calls when that method returns an Option once the plans are made, none for any other value.
     */
    private function optionMethodCalledBy(Expr $value): TreeMethod|null
    {
        $target = $this->calls->targetOf($value);
        $called = $target === null ? null : $this->methods[$target] ?? null;

        if ($called === null) {
            return null;
        }

        $isOption = isset($this->planned[$target]) || $this->isConverted($called) || self::hasBlankReturn($called);

        if ($isOption) {
            return $called;
        }

        return null;
    }

    /**
     * Plans what a call of a method of the plan becomes: a comparison with a blank string asks the Option, a local that
     * keeps the text is read as an Option, and a method that returns it joins the plan.
     *
     * @param  TreeFile  $file
     * @param  New_|StaticCall|MethodCall  $call
     * @param  int  $depth
     * @return void
     *
     * @throws BlankDefaultLeft when the call reads the text any other way
     */
    private function planCall(TreeFile $file, New_|StaticCall|MethodCall $call, int $depth): void
    {
        $line = $call->getStartLine();
        $location = "{$file->path}:{$line}";
        $old = $call->getAttribute('parent');

        if ($call->isPartialFunctionApplication()) {
            throw BlankDefaultLeft::because("passed on as a callable at {$location}");
        }

        if ($old instanceof Expr && BlankComparison::subjectOf($old) === $call) {
            $new = BlankComparison::questionOf($call, $old);

            $this->reads[] = new FileReplacement($file, new NodeReplacement($old, $new));

            return;
        }

        if ($old instanceof Assign && $old->expr === $call) {
            $this->planLocal($file, $old);

            return;
        }

        if ($old instanceof Return_) {
            $this->planCarry($old, $depth, $location);

            return;
        }

        $isHandOn = $old instanceof Arg || $old instanceof ArrayItem || $old instanceof PropertyHook;

        if ($isHandOn && ($this->followHandOn)($old)) {
            return;
        }

        throw BlankDefaultLeft::because("its text is read as a text at {$location}");
    }

    /**
     * Plans the reads of the local that keeps the text, which becomes the Option.
     *
     * @param  TreeFile  $file
     * @param  Assign  $assignment
     *
     * @throws BlankDefaultLeft
     */
    private function planLocal(TreeFile $file, Assign $assignment): void
    {
        $variable = TreeVariable::ofLocal($assignment);

        foreach (new BlankDefaultReadFinder($variable, $this->followHandOn)->replacements() as $replacement) {
            $this->reads[] = new FileReplacement($file, $replacement);
        }
    }

    /**
     * Adds the method that returns the text it called for to the plan.
     *
     * @param  Return_  $return
     * @param  int  $depth
     * @param  string  $location
     *
     * @throws BlankDefaultLeft
     */
    private function planCarry(Return_ $return, int $depth, string $location): void
    {
        $function = TreeMethod::functionOf($return);
        $caller = $function instanceof ClassMethod ? $this->methodOf($function) : null;

        if ($caller === null) {
            throw BlankDefaultLeft::because("its text is returned by a function the tool does not follow at {$location}");
        }

        $this->add($caller, $depth + 1);
    }

    /**
     * The method of the tree that returns a text, as the declaration is, none for any other declaration.
     */
    private function methodOf(ClassMethod $declaration): TreeMethod|null
    {
        $className = TreeMethod::classOf($declaration)?->namespacedName?->toString();

        if ($className === null) {
            return null;
        }

        $target = CallTargetReader::targetOf($className, $declaration->name->toString());
        $method = $this->methods[$target] ?? null;

        if ($method?->method === $declaration) {
            return $method;
        }

        return null;
    }

    /**
     * Whether the node is a return of the method's own body.
     */
    private static function isReturnOfMethod(Node $node, ClassMethod $method): bool
    {
        return $node instanceof Return_ && TreeMethod::functionOf($node) === $method;
    }
}
