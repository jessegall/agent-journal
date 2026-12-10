<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ServiceNamesValidator;

/**
 * A class that carries out the operations of one subject is named <Subject>Service, never with a suffix of its own:
 * a Support class whose name ends in a gerund fails, unless it is on the list of those that are no service.
 */
final class ServiceNamesTest extends TestCase
{
    public function test_no_support_class_is_named_with_a_gerund_alone(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(ServiceNamesValidator::class));
    }
}
