<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests;

use Domain\Autofill\Support\DraftReader;
use Domain\Autofill\Tests\Support\SeedsDrafts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DraftReader::class)]
final class DraftReaderTest extends EngineTestCase
{
    use SeedsDrafts;

    public function test_an_agent_can_draft_once_an_account_is_connected(): void
    {
        $this->actor();

        $reader = $this->app->make(DraftReader::class);

        $this->assertFalse($reader->canDraft());

        $this->codexAccount('Work');

        $this->assertTrue($reader->canDraft());
    }

    public function test_a_draft_is_read_by_who_asked_for_it_alone(): void
    {
        $reader = $this->app->make(DraftReader::class);
        $owner = $this->actor();
        $draft = $this->waitingDraft();

        $this->assertTrue($reader->find($owner, $draft->id)->isDefined());
        $this->assertTrue($reader->find($this->newActor(), $draft->id)->isEmpty());
    }
}
