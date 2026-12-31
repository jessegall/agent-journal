<?php

declare(strict_types=1);

namespace Tests\Engine\Triggers;

use App\Engine\Bus\EventSourceRegistry;
use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\States\Enums\HookType;
use App\Engine\Triggers\BeforeCommand;
use App\Engine\Triggers\Events\WordsShown;
use App\Engine\Triggers\Exceptions\TriggerConflict;
use App\Engine\Triggers\Exceptions\TriggerUnfit;
use App\Engine\Triggers\MessageWord;
use App\Engine\Triggers\TriggerRegistry;
use Tests\Fixtures\Triggers\EarlyToolTrigger;
use Tests\Fixtures\Triggers\FirstTrigger;
use Tests\Fixtures\Triggers\TwinTrigger;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TriggerRegistry::class)]
final class TriggerRegistryTest extends EngineTestCase
{
    public function test_two_triggers_under_one_key_are_refused_by_name(): void
    {
        $this->expectException(TriggerConflict::class);
        $this->expectExceptionMessage(TwinTrigger::class);

        $this->registryOf(FirstTrigger::class, TwinTrigger::class)->keys();
    }

    public function test_a_second_trigger_listens_to_the_same_event(): void
    {
        $registry = $this->registryOf(MessageWord::class, FirstTrigger::class);

        $this->assertSame(['message.word', 'fixture.twice'], $registry->keysOn(WordsShown::class));
    }

    public function test_a_hook_is_indexed_apart_from_events(): void
    {
        $registry = $this->registryOf(MessageWord::class, BeforeCommand::class);

        $this->assertSame(['command.before'], $registry->keysOn(HookType::ToolRequested));
    }

    public function test_a_trigger_that_cannot_hold_a_tool_back_from_its_source_is_refused(): void
    {
        $this->expectException(TriggerUnfit::class);

        $this->registryOf(EarlyToolTrigger::class)->keys();
    }

    public function test_the_engine_gives_its_triggers_and_none_of_a_domain_that_is_not_running(): void
    {
        $registry = $this->app->make(TriggerRegistry::class);

        $this->assertContains('message.word', $registry->keys());
        $this->assertContains('tool.before', $registry->keys());
        $this->assertTrue($registry->find('test_extension.note_created')->isEmpty());
    }

    /**
     * A registry of a journal that holds just these classes.
     *
     * @param  class-string  ...$classes
     * @return TriggerRegistry
     */
    private function registryOf(string ...$classes): TriggerRegistry
    {
        $listed = array_map(static fn (string $class): JournalClass => new JournalClass($class, JournalClass::ENGINE), $classes);
        $journal = $this->createStub(Journal::class);

        $journal->method('extensions')->willReturn(new ClassSelection(array_values($listed)));

        return new TriggerRegistry($journal, new EventSourceRegistry($journal));
    }
}
