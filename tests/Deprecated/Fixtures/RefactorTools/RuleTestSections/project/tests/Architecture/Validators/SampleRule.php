<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RuleTestSections\Project\Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;

/**
 * A listed rule with no tests yet.
 */
final readonly class SampleRule extends ArchitectureValidator
{
    public function key(): string
    {
        return 'sample';
    }
}
