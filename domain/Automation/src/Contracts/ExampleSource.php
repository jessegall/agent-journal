<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use Domain\Automation\Dto\AutomationExample;

/**
 * Examples a user can start a new automation from. A domain brings those that use a step or an event of its own.
 */
interface ExampleSource
{
    /**
     * @return list<AutomationExample>
     */
    public function examples(): array;
}
