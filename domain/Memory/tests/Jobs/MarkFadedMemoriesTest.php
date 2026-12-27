<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Jobs;

use App\Engine\Domains\DomainRegistry;
use Domain\Chat\ChatDomain;
use Domain\Memory\Commands\FadeMemories\FadeMemoriesHandler;
use Domain\Memory\Jobs\MarkFadedMemories;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesOutDomains;

#[TestSubject(MarkFadedMemories::class)]
final class MarkFadedMemoriesTest extends EngineTestCase
{
    use LeavesOutDomains;

    public function test_without_the_chat_memories_still_fade_and_only_their_mark_is_left_out(): void
    {
        $withoutChat = $this->domainsWithout(ChatDomain::class);

        $this->assertTrue($this->app->make(DomainRegistry::class)->loads(MarkFadedMemories::class));
        $this->assertFalse($withoutChat->loads(MarkFadedMemories::class));
        $this->assertTrue($withoutChat->loads(FadeMemoriesHandler::class));
    }
}
