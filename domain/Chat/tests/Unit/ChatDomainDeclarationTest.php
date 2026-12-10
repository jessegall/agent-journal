<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Unit;

use Domain\Chat\ChatDomain;
use Domain\Memory\MemoryDomain;
use Domain\Problems\ProblemsDomain;
use Domain\Questions\QuestionsDomain;
use Domain\Scripts\ScriptsDomain;
use Domain\Sequences\SequencesDomain;
use PHPUnit\Framework\TestCase;
use Tests\Deprecated\Support\Assertions\AssertsDomainDeclarations;

/**
 * The Chat domain describes itself, requires only the domains that were approved and exports its listed types.
 */
final class ChatDomainDeclarationTest extends TestCase
{
    use AssertsDomainDeclarations;

    public function test_it_describes_itself_requires_only_what_was_approved_and_exports_its_listed_types(): void
    {
        $chat = new ChatDomain();
        $required = [QuestionsDomain::class, MemoryDomain::class, ProblemsDomain::class];

        $this->assertDeclares($chat, $required);
        $this->assertSame([ScriptsDomain::class, SequencesDomain::class], $chat->optionalRequires());
    }
}
