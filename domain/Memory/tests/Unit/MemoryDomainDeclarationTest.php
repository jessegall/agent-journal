<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Unit;

use Domain\Memory\MemoryDomain;
use PHPUnit\Framework\TestCase;
use Tests\Support\Assertions\AssertsDomainDeclarations;

/**
 * The Memory domain describes itself, requires only the domains that were approved and exports its listed types.
 */
final class MemoryDomainDeclarationTest extends TestCase
{
    use AssertsDomainDeclarations;

    public function test_it_describes_itself_requires_only_what_was_approved_and_exports_its_listed_types(): void
    {
        $this->assertDeclares(new MemoryDomain(), [], [
            'MemoryCard',
            'MemoryEvent',
            'MemoryRepository',
            'MemoryPage',
            'MemoryRevised',
            'MemoryRevisionChanged',
            'MemorySaved',
            'MemoryWeighed',
        ]);
    }
}
