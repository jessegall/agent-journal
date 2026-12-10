<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Processes;

use App\Deprecated\Shell\Data\RuleReference;
use App\Deprecated\Shell\Data\RuleScope;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Rules\BuiltIn\BuiltInShellRuleSet;
use Tests\Deprecated\TestCase;

/**
 * The JSON a rule is stored as is pinned by the digests approvals and the frozen corpus classifications bind: a check
 * rule with its contract, and a project rule that replaces it, keep their digests and read back to the same rule,
 * also through the fromJson and listFromJson their casts read with.
 */
final class StoredRuleShapeTest extends TestCase
{
    private const string REPLACED_LABEL = 'core core.php.artisan-test@1';

    private const string VALIDATION_RULE = 'core.php.artisan-test';

    private const string RULE_DIGEST = '5fadf476c752f9a7fd3e7b46b58e954c9f207f4e666856cb87dca87e3d796d10';

    private const string CONTRACT_DIGEST = '92af1389e389ff69c4f634bdba8ab6c38ca0e20b692b386787de57bcb4ffac97';

    private const string REPLACING_DIGEST = '304ee3da4dd255f1767386546436812ddb6f303f1f40a0d5b3e8bcad6f3ea10d';

    public function test_a_validation_rule_and_its_contract_keep_their_stored_digests(): void
    {
        $rule = $this->validateRule();

        $this->assertSame(self::RULE_DIGEST, $rule->digest());
        $this->assertSame(self::CONTRACT_DIGEST, $rule->contracts[0]->digest());
        $this->assertSame(self::RULE_DIGEST, $this->readBack($rule)->digest());
    }

    public function test_a_project_rule_replacing_a_core_rule_keeps_its_stored_digest(): void
    {
        $core = $this->validateRule();
        $replacing = $core->ownedBy(RuleScope::project(), 2)
            ->replacing(new RuleReference($core->scope, $core->id, $core->revision));

        $this->assertSame(self::REPLACING_DIGEST, $replacing->digest());
        $this->assertSame(self::REPLACING_DIGEST, $this->readBack($replacing)->digest());
        $this->assertSame(self::REPLACED_LABEL, $this->readBack($replacing)->replaces[0]->label());
    }

    public function test_a_stored_rule_reads_back_through_its_cast_to_the_same_json_and_digest(): void
    {
        $core = $this->validateRule();
        $replacing = $core->ownedBy(RuleScope::project(), 2)
            ->replacing(new RuleReference($core->scope, $core->id, $core->revision));
        $stored = json_encode($core->toArray(), JSON_THROW_ON_ERROR);
        $storedList = json_encode([$core->toArray(), $replacing->toArray()], JSON_THROW_ON_ERROR);
        $read = ShellRule::from(json_decode($stored, true, flags: JSON_THROW_ON_ERROR));
        $readList = ShellRule::collect(json_decode($storedList, true, flags: JSON_THROW_ON_ERROR));

        $this->assertSame($stored, json_encode($read->toArray(), JSON_THROW_ON_ERROR));
        $this->assertSame(self::RULE_DIGEST, $read->digest());
        $actual = json_encode(array_map(fn (ShellRule $rule) => $rule->toArray(), $readList), JSON_THROW_ON_ERROR);
        $this->assertSame(
            $storedList,
            $actual,
        );
        $digests = array_map(fn (ShellRule $rule) => $rule->digest(), $readList);
        $this->assertSame(
            [self::RULE_DIGEST, self::REPLACING_DIGEST],
            $digests,
        );
    }

    private function validateRule(): ShellRule
    {
        $rules = array_filter(
            $this->app->make(BuiltInShellRuleSet::class)->rules(),
            fn (ShellRule $rule): bool => $rule->id === self::VALIDATION_RULE,
        );

        return array_values($rules)[0];
    }

    private function readBack(ShellRule $rule): ShellRule
    {
        return ShellRule::from(json_decode(json_encode($rule->toArray(), JSON_THROW_ON_ERROR), true));
    }
}
