<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Stmt\ClassMethod;

/**
 * The conditions a scope writes out on its query, each with the call that tests it, and whether they are all it does.
 */
final readonly class ScopeConditionList
{
    /**
     * @param  ClassMethod  $scope
     * @param  array<string, MethodCall>  $calls
     * @param  bool  $isWhole
     */
    public function __construct(
        public ClassMethod $scope,
        public array $calls,
        public bool $isWhole,
    ) {}

    /**
     * The conditions, each as one line of column, operator and value.
     *
     * @return list<string>
     */
    public function conditions(): array
    {
        return array_keys($this->calls);
    }

    /**
     * Whether the scope writes out every condition of the other scope, which tests those conditions and nothing else.
     */
    public function writesOut(self $other): bool
    {
        $isScopeCall = $other->isWhole && $other->calls !== [];

        return $isScopeCall && array_diff($other->conditions(), $this->conditions()) === [];
    }

    /**
     * Whether the two scopes test exactly the same conditions and nothing else.
     */
    public function isSameConditionAs(self $other): bool
    {
        return $this->isWhole && $this->writesOut($other) && $other->writesOut($this);
    }
}
