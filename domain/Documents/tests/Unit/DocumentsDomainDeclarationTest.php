<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Unit;

use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Documents\DocumentsDomain;
use PHPUnit\Framework\TestCase;

/**
 * The Documents domain is registered and requires Chat and Comments.
 */
final class DocumentsDomainDeclarationTest extends TestCase
{
    public function test_it_is_registered_and_requires_chat_and_comments(): void
    {
        $domains = require dirname(__DIR__, 4).'/bootstrap/domains.php';

        $this->assertContains(DocumentsDomain::class, $domains);
        $this->assertSame([ChatDomain::class, CommentsDomain::class], new DocumentsDomain()->requires());
    }
}
