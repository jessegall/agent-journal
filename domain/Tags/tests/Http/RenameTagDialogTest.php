<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Http;

use App\Engine\Domains\QueryLimit;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Http\Data\DialogReferenceData;
use Domain\Tags\Http\Dialogs\RenameTagDialog;
use Domain\Tags\Models\Tag;
use Domain\Tags\Tests\Support\SeedsTags;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RenameTagDialog::class)]
final class RenameTagDialogTest extends EngineTestCase
{
    use SeedsTags;

    public function test_the_dialog_shows_more_choices_than_one_query_can_return(): void
    {
        $this->actor();

        $tag = $this->tag('parcels', $this->bookmarkReference());

        $this->manyTags($this->bookmarkReference(), QueryLimit::RECORD_LIMIT + 1);

        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));

        $reference = DialogReferenceData::forRecord(RenameTagDialog::class, $tag->id);

        $this->assertDialog('/tags', $reference,
            fn (AssertableInertia $dialog) => $dialog
                ->has('dialog.choices', 501)
                ->where('dialog.choices.0.joinedCount', 2));
    }

    public function test_the_name_is_changed_on_its_page_and_a_name_that_is_taken_says_so_under_the_field(): void
    {
        $this->actor();

        $tag = $this->tag('parcels', $this->bookmarkReference());

        $this->tag('delivery', $this->bookmarkReference());

        $address = route('tags.show', $tag->id);
        $reference = DialogReferenceData::forRecord(RenameTagDialog::class, $tag->id);

        $content = $this->assertDialog($address, $reference, fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.name', 'parcels')
            ->has('dialog.choices', 1));

        $href = $content['renameHref'];

        $this->from($address)->post($href, ['name' => 'boxes'])->assertRedirect($address);

        $this->assertSame('boxes', Tag::query()->findOrFail($tag->id)->name);

        $this->withExceptionHandling()
            ->from($address)
            ->post($href, ['name' => 'Delivery'])
            ->assertSessionHasErrors();

        $this->assertSame('boxes', Tag::query()->findOrFail($tag->id)->name);
    }
}
