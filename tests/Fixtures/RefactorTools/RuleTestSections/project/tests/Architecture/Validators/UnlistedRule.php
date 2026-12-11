<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RuleTestSections\Project\Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;

/**
 * A rule the registry does not list, with no tests yet.
 */
final readonly class UnlistedRule extends ArchitectureValidator
{
    public function key(): string
    {
        return 'unlisted';
    }
}
