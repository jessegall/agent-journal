<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RuleTestSections\Project\Tests\Architecture\Validators;

use Tests\Architecture\Engine\CodeValidator;

/**
 * An abstract rule: it holds no tests of its own.
 */
abstract class BaseRule extends CodeValidator
{
    abstract public function key(): string;
}
