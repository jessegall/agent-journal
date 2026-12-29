<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateTestNoteCommand::class)]
final class CreateTestNoteTest extends EngineTestCase
{
    public function test_a_note_belongs_to_the_actor_that_creates_it(): void
    {
        $actor = $this->actor();
        $data = CreateNoteData::new('Winter coats');
        $note = $this->dispatch(new CreateTestNoteCommand($data));

        $this->assertSame('Winter coats', $note->title);
        $this->assertSame($actor->actorId(), $note->actorId);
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
