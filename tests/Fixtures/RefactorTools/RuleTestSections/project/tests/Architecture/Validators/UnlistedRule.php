<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RuleTestSections\Project\Tests\Architecture\Validators;

use Tests\Architecture\Engine\CodeValidator;

/**
 * A rule the registry does not list, with no tests yet.
 */
final readonly class UnlistedRule extends CodeValidator
{
    public function key(): string
    {
        return 'unlisted';
    }
}
