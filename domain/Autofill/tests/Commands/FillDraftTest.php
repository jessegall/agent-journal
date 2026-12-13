<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\DialogDraftStatus;
use Domain\Autofill\Commands\FillDraft\FillDraftCommand;
use Domain\Autofill\Data\FillDraftData;
use Domain\Autofill\Events\DraftUpdated;
use Domain\Autofill\Exceptions\DraftRefused;
use Domain\Autofill\Models\Draft;
use Domain\Autofill\Tests\Support\SeedsDrafts;

#[Tests(FillDraftCommand::class)]
final class FillDraftTest extends EngineTestCase
{
    use SeedsDrafts;

    private const string TITLE = 'Fix the login page';

    public function test_the_values_fill_the_fields(): void
    {
        $draft = $this->draftIn($this->chatIdOf($this->actor()));

        $this->recordEvents();

        $filled = $this->dispatch(new FillDraftCommand($draft->id, self::titled('title')));

        $this->assertSame(DialogDraftStatus::Filled, $filled->status);
        $this->assertSame(['title' => self::TITLE], Draft::query()->findOrFail($draft->id)->asDialogDraft()->values);
        $this->assertRaised(DraftUpdated::class);
    }

    public function test_a_field_the_form_does_not_have_is_refused(): void
    {
        $draft = $this->draftIn($this->chatIdOf($this->actor()));
        $command = new FillDraftCommand($draft->id, self::titled('colour'));

        $this->assertThrows(fn () => $this->dispatch($command), DraftRefused::class);
        $this->assertDatabaseHas('drafts', ['id' => $draft->id, 'status' => DialogDraftStatus::Waiting]);
    }

    public function test_a_draft_is_filled_once(): void
    {
        $draft = $this->draftIn($this->chatIdOf($this->actor()));
        $command = new FillDraftCommand($draft->id, self::titled('title'));

        $this->dispatch($command);

        $this->assertThrows(fn () => $this->dispatch($command), DraftRefused::class);
    }

    private static function titled(string $field): FillDraftData
    {
        return FillDraftData::from(['values' => [['name' => $field, 'value' => self::TITLE]]]);
    }
}
