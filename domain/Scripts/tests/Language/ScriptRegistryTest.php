<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Language;

use App\Engine\Bus\EventSourceRegistry;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\Journal;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Triggers\TriggerRegistry;
use Domain\Scripts\Exceptions\ScriptKeywordRefused;
use Domain\Scripts\Language\ScriptRegistry;
use Domain\Scripts\Tests\Fixtures\EchoKeyword;
use Domain\Scripts\Tests\Fixtures\EchoWordsDomain;
use Domain\Scripts\Tests\Fixtures\SecondEchoKeyword;
use Domain\Scripts\Tests\Fixtures\TwinWordsDomain;
use Illuminate\Filesystem\Filesystem;
use Psr\Log\NullLogger;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptRegistry::class)]
final class ScriptRegistryTest extends EngineTestCase
{
    /**
     * A folder with no core domain in it, so a test runs only the domains it names.
     */
    private const string NO_CORE_DOMAINS = __DIR__.'/../../../../tests/Engine/Fixtures/NoCoreDomains';

    public function test_each_request_of_one_worker_gets_its_own_triggers(): void
    {
        $first = $this->app->make(ScriptRegistry::class);
        $sameRequest = $this->app->make(ScriptRegistry::class);

        $this->app->forgetScopedInstances();

        $nextRequest = $this->app->make(ScriptRegistry::class);

        $this->assertSame($first, $sameRequest);
        $this->assertNotSame($first, $nextRequest);
        $this->assertNotSame($first->triggers()[0] ?? null, $nextRequest->triggers()[0] ?? null);
    }

    public function test_a_word_a_domain_adds_is_found_by_its_words(): void
    {
        $registry = $this->registryOf(EchoWordsDomain::class);

        $this->assertInstanceOf(EchoKeyword::class, $registry->keywordOf('ECHO')->get());
        $this->assertTrue($registry->keywordOf('SHOUT')->isEmpty());
    }

    public function test_two_words_with_the_same_words_are_refused_naming_both(): void
    {
        $registry = $this->registryOf(TwinWordsDomain::class);

        $this->expectExceptionObject(
            ScriptKeywordRefused::duplicateWords('ECHO', EchoKeyword::class, SecondEchoKeyword::class),
        );

        $registry->keywords();
    }

    /**
     * The registry of the words the domains add.
     */
    private function registryOf(string ...$domains): ScriptRegistry
    {
        $registry = new DomainRegistry(
            array_values($domains),
            new Filesystem(),
            self::NO_CORE_DOMAINS,
            $this->app->make(ReflectorFactory::class),
            $this->app->make(SwitchedOffDomainReader::class),
            new NullLogger(),
        );

        $journal = new Journal($registry, $this->app->make(ReflectorFactory::class));

        return new ScriptRegistry($journal, new TriggerRegistry($journal, new EventSourceRegistry($journal)));
    }
}
