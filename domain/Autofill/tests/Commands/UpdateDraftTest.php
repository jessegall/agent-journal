<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\DialogDraftStatus;
use Domain\Autofill\Commands\UpdateDraft\UpdateDraftCommand;
use Domain\Autofill\Data\UpdateDraftData;
use Domain\Autofill\Events\DraftUpdated;
use Domain\Autofill\Exceptions\DraftRefused;
use Domain\Autofill\Models\Draft;
use Domain\Autofill\Tests\Support\SeedsDrafts;

#[CommandTest(UpdateDraftCommand::class)]
final class UpdateDraftTest extends EngineTestCase
{
    use SeedsDrafts;

    private const string TITLE = 'Fix the login page';

    public function test_the_values_fill_the_fields(): void
    {
        $draft = $this->draftIn($this->chatIdOf($this->actor()));

        $this->recordEvents();

        $filled = $this->dispatch(new UpdateDraftCommand($draft->id, self::titled('title')));

        $this->assertSame(DialogDraftStatus::Filled, $filled->status);
        $this->assertSame(['title' => self::TITLE], Draft::query()->findOrFail($draft->id)->asDialogDraft()->values);
        $this->assertRaised(DraftUpdated::class);
    }

    public function test_a_field_the_form_does_not_have_is_refused(): void
    {
        $draft = $this->draftIn($this->chatIdOf($this->actor()));
        $command = new UpdateDraftCommand($draft->id, self::titled('colour'));

        $this->assertThrows(fn () => $this->dispatch($command), DraftRefused::class);

        $this->assertDatabaseHas('drafts', [
            'id' => $draft->id,
            'status' => DialogDraftStatus::Waiting,
        ]);
    }

    public function test_a_draft_is_filled_once(): void
    {
        $draft = $this->draftIn($this->chatIdOf($this->actor()));
        $command = new UpdateDraftCommand($draft->id, self::titled('title'));

        $this->dispatch($command);

        $this->assertThrows(fn () => $this->dispatch($command), DraftRefused::class);
    }

    public function test_a_waiting_draft_left_unfilled_is_refused_with_why(): void
    {
        $draft = $this->draftIn($this->chatIdOf($this->actor()));

        $refused = $this->dispatch(new UpdateDraftCommand($draft->id, self::unfilled()));

        $this->assertSame(DialogDraftStatus::Refused, $refused->status);
        $this->assertTrue($refused->refusal->isDefined());
    }

    public function test_a_late_refusal_leaves_a_filled_draft_filled(): void
    {
        $draft = $this->draftIn($this->chatIdOf($this->actor()));

        $this->dispatch(new UpdateDraftCommand($draft->id, self::titled('title')));

        $late = $this->dispatch(new UpdateDraftCommand($draft->id, self::unfilled()));

        $this->assertSame(DialogDraftStatus::Filled, $late->status);
        $this->assertTrue($late->refusal->isEmpty());
    }

    private static function titled(string $field): UpdateDraftData
    {
        return UpdateDraftData::from([
            'status' => DialogDraftStatus::Filled,
            'values' => [
                [
                    'name' => $field,
                    'value' => self::TITLE,
                ],
            ],
        ]);
    }

    private static function unfilled(): UpdateDraftData
    {
        return UpdateDraftData::from(DialogDraftStatus::Refused);
    }
}
