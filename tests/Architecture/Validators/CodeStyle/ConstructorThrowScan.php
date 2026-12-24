<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each constructor that throws, itself or through a method of its own class, or calls an assert method of any class,
 * as Class|path:line; which of those classes are value classes is asked of the running code afterwards.
 *
 * @extends CodeValidator<string>
 */
final readonly class ConstructorThrowScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'constructor-throws-2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];
        $path = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->path);

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $declared) {
            $constructor = $declared->getMethod('__construct');

            if ($constructor !== null && self::throwsIn($declared, $constructor)) {
                $class = $declared->namespacedName?->toString() ?? '';

                $findings[] = "{$class}|{$path}:{$constructor->getStartLine()}";
            }
        }

        return $findings;
    }

    /**
     * @param  ClassLike  $declared
     * @param  ClassMethod  $constructor
     * @return bool
     */
    private static function throwsIn(ClassLike $declared, ClassMethod $constructor): bool
    {
        $body = $constructor->stmts ?? [];

        $throws = NodeIndex::findFirstInstanceOf($body, Throw_::class) !== null;

        if ($throws || NodeIndex::findFirst($body, self::isAssertCall(...)) !== null) {
            return true;
        }

        /**
         * @var list<MethodCall|StaticCall> $selfCalls
         */
        $selfCalls = NodeIndex::find($body, self::isSelfCall(...));

        foreach ($selfCalls as $call) {
            $method = $declared->getMethod(self::calledName($call));

            if ($method !== null && NodeIndex::findFirstInstanceOf($method->stmts ?? [], Throw_::class) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * A call of a method of the class itself: $this->check() or self::check().
     */
    private static function isSelfCall(Node $node): bool
    {
        $isInstanceCall = $node instanceof MethodCall && $node->var instanceof Variable && $node->var->name === 'this';

        $isStaticCall = $node instanceof StaticCall && $node->class instanceof Name
            && in_array($node->class->toLowerString(), ['self', 'static'], true);

        return ($isInstanceCall || $isStaticCall) && $node->name instanceof Identifier;
    }

    /**
     * A call of a method whose name starts with assert, on any object or class: a check by another name.
     */
    private static function isAssertCall(Node $node): bool
    {
        if (! $node instanceof MethodCall && ! $node instanceof StaticCall) {
            return false;
        }

        return str_starts_with(self::calledName($node), 'assert');
    }

    /**
     * @param  MethodCall|StaticCall  $call
     * @return string
     */
    private static function calledName(MethodCall|StaticCall $call): string
    {
        if ($call->name instanceof Identifier) {
            return $call->name->toString();
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
