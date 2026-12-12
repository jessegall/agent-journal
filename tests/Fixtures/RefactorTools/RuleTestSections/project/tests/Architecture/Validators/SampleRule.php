<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RuleTestSections\Project\Tests\Architecture\Validators;

use Tests\Architecture\Engine\CodeValidator;

/**
 * A listed rule with no tests yet.
 */
final readonly class SampleRule extends CodeValidator
{
    public function key(): string
    {
        return 'sample';
    }
}
