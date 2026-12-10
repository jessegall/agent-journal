<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\DomainHandlerBaseValidator;
use Tests\Architecture\Validators\RemovedAuthorizationNameValidator;

/**
 * Each domain has exactly one handler base, named for the domain in the singular plus CommandHandler, in its
 * Commands/Support folder, and every concrete handler of the domain is final readonly and extends that base directly.
 */
final class HandlerBaseTest extends TestCase
{
    public function test_every_domain_handler_extends_its_domains_one_base_directly(): void
    {
        $faults = ArchitectureTester::findingsOf(DomainHandlerBaseValidator::class);

        $this->assertNoResults($faults);
    }

    public function test_nothing_names_a_removed_authorization_excerpt(): void
    {
        $found = ArchitectureTester::findingsOf(RemovedAuthorizationNameValidator::class);

        $this->assertNoResults($found);
    }
}
