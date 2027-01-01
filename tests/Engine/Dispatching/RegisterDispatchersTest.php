<?php

declare(strict_types=1);

namespace Tests\Engine\Dispatching;

use App\Engine\Dispatching\Dispatchers;
use App\Engine\Dispatching\JournalEngine;
use App\Engine\Dispatching\RegisterDispatchers;
use App\Engine\Domains\Contracts\Journal;
use Domain\TestExtension\Dispatchers\ArchiveDispatcher;
use Domain\TestExtension\Dispatchers\NotesDispatcher;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RegisterDispatchers::class)]
final class RegisterDispatchersTest extends EngineTestCase
{
    /**
     * @return list<class-string>
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }

    public function test_an_extension_adds_a_dispatcher_and_switches_one_off(): void
    {
        $dispatchers = $this->app->make(Journal::class)->dispatchers()->all();
        $names = array_map(static fn (object $dispatcher): string => $dispatcher->name, $dispatchers);

        $this->assertContains(NotesDispatcher::class, $names);
        $this->assertNotContains(ArchiveDispatcher::class, $names);
    }

    public function test_the_engine_knows_a_dispatcher_by_its_domain_and_name(): void
    {
        $dispatchers = $this->app->make(Dispatchers::class);
        $engine = $this->app->make(JournalEngine::class, ['dispatchers' => $dispatchers]);

        $this->app->make(RegisterDispatchers::class)->register($engine);

        $this->assertContains('test-extension.notes', $dispatchers->keys());
    }
}
