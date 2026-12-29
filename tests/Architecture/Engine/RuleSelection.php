<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use App\Engine\Options\Option;

/**
 * Selects the rules whose project tests match the run's filter.
 */
final readonly class RuleSelection
{
    /**
     * @param  Option<string>  $filter
     */
    public function __construct(private Option $filter) {}

    /**
     * Whether the run asks the rule to judge the project.
     */
    public function includes(string $rule): bool
    {
        if ($this->filter->isEmpty()) {
            return true;
        }

        $filter = $this->filter->get();
        $pattern = '/'.str_replace('/', '\\/', $filter).'/i';
        $name = class_basename($rule);
        $test = 'Tests\\Architecture\\ArchitectureTest::test_the_project_keeps_the_rule with data set "'.$name.'"';

        return @preg_match($pattern, $test) === 1;
    }
}
