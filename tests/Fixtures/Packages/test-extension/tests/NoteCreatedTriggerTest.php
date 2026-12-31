<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Triggers\TriggerConditionFactory;
use App\Engine\Triggers\TriggerRegistry;
use Domain\TestExtension\Events\NoteCreated;
use Domain\TestExtension\TestExtensionDomain;
use Domain\TestExtension\Triggers\NoteCreatedFact;
use Domain\TestExtension\Triggers\NoteCreatedTrigger;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteCreatedTrigger::class)]
final class NoteCreatedTriggerTest extends EngineTestCase
{
    public function test_the_trigger_of_the_package_happens_only_to_the_one_who_created_the_note(): void
    {
        $actor = $this->actor();
        $trigger = $this->app->make(TriggerRegistry::class)->find('test_extension.note_created')->get();
        $condition = $this->app->make(TriggerConditionFactory::class)->checkedRow(
            ['key' => 'test_extension.note_created'],
            $actor,
        );

        $facts = iterator_to_array($trigger->factsFor(new NoteCreated('note', $actor->actorId())));

        $this->assertSame([$actor->actorId()], array_map(static fn (NoteCreatedFact $one): string => $one->actorId, $facts));
        $this->assertTrue($trigger->matches($facts[0], $condition));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
