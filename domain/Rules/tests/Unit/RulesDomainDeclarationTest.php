<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Unit;

use Domain\Rules\RulesDomain;
use PHPUnit\Framework\TestCase;
use Tests\Support\Assertions\AssertsDomainDeclarations;

/**
 * The Rules domain describes itself, requires only the domains that were approved and exports its listed types.
 */
final class RulesDomainDeclarationTest extends TestCase
{
    use AssertsDomainDeclarations;

    public function test_it_describes_itself_requires_only_what_was_approved_and_exports_its_listed_types(): void
    {
        $this->assertDeclares(new RulesDomain(), [], [
            'ApproveRuleCommand',
            'DenyRuleCommand',
            'RuleApproved',
            'RuleDetails',
            'RuleFilters',
            'RuleList',
            'RuleRepository',
            'RuleMissing',
            'RuleNotProposed',
            'RuleRefused',
            'RuleRemoved',
            'RuleStatus',
            'RuleView',
        ]);
    }
}
