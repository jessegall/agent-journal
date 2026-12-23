<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Jobs;

use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Domain\Chat\ChatDomain;
use Domain\Memory\Commands\FadeMemories\FadeMemoriesHandler;
use Domain\Memory\Jobs\MarkFadedMemories;
use Illuminate\Filesystem\Filesystem;
use Psr\Log\NullLogger;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(MarkFadedMemories::class)]
final class MarkFadedMemoriesTest extends EngineTestCase
{
    private const string NO_CORE_DOMAINS = __DIR__.'/../../../../tests/Engine/Fixtures/NoCoreDomains';

    public function test_without_the_chat_memories_still_fade_and_only_their_mark_is_left_out(): void
    {
        $domains = array_map(get_class(...), $this->app->make(DomainRegistry::class)->domains());
        $withoutChat = $this->registryOf(array_values(array_diff($domains, [ChatDomain::class])));

        $this->assertTrue($this->registryOf($domains)->loads(MarkFadedMemories::class));
        $this->assertFalse($withoutChat->loads(MarkFadedMemories::class));
        $this->assertTrue($withoutChat->loads(FadeMemoriesHandler::class));
    }

    /**
     * @param  list<class-string>  $domains
     */
    private function registryOf(array $domains): DomainRegistry
    {
        return new DomainRegistry(
            $domains,
            new Filesystem(),
            self::NO_CORE_DOMAINS,
            $this->app->make(ReflectorFactory::class),
            $this->app->make(SwitchedOffDomainReader::class),
            new NullLogger(),
        );
    }
}
