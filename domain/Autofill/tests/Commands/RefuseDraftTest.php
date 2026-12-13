<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\DialogDraftStatus;
use Domain\Autofill\Commands\FillDraft\FillDraftCommand;
use Domain\Autofill\Commands\RefuseDraft\RefuseDraftCommand;
use Domain\Autofill\Data\FillDraftData;
use Domain\Autofill\Tests\Support\SeedsDrafts;

#[Tests(RefuseDraftCommand::class)]
final class RefuseDraftTest extends EngineTestCase
{
    use SeedsDrafts;

    public function test_a_waiting_draft_is_refused_with_why(): void
    {
        $draft = $this->draftIn($this->chatIdOf($this->actor()));

        $refused = $this->dispatch(new RefuseDraftCommand($draft->id));

        $this->assertSame(DialogDraftStatus::Refused, $refused->status);
        $this->assertTrue($refused->refusal->isDefined());
    }

    public function test_a_filled_draft_stays_filled(): void
    {
        $draft = $this->draftIn($this->chatIdOf($this->actor()));
        $data = FillDraftData::from(['values' => [['name' => 'title', 'value' => 'Fix it']]]);

        $this->dispatch(new FillDraftCommand($draft->id, $data));

        $this->assertSame(DialogDraftStatus::Filled, $this->dispatch(new RefuseDraftCommand($draft->id))->status);
    }
}
