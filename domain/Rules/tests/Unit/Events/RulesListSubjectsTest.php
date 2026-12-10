<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Unit\Events;

use App\Http\Enums\PageData;
use Domain\Rules\Events\RuleRefused;
use Domain\Rules\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\AssertsListSubjects;

/**
 * A refused rule refreshes the rules list and no other.
 */
final class RulesListSubjectsTest extends TestCase
{
    use AssertsListSubjects;

    public function test_a_refused_rule_refreshes_the_rules_list(): void
    {
        $this->assertChangesOnlyLists(new RuleRefused('rule'), PageData::Rules);
    }
}
