<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Unit;

use Domain\Scripts\ScriptsDomain;
use Domain\Sequences\SequencesDomain;
use PHPUnit\Framework\TestCase;
use Tests\Deprecated\Support\Assertions\AssertsDomainDeclarations;

/**
 * The Sequences domain describes itself, requires only the domains that were approved and exports its listed types.
 */
final class SequencesDomainDeclarationTest extends TestCase
{
    use AssertsDomainDeclarations;

    public function test_it_describes_itself_requires_only_what_was_approved_and_exports_its_listed_types(): void
    {
        $this->assertDeclares(new SequencesDomain(), [ScriptsDomain::class]);
    }
}
