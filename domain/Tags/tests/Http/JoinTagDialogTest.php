<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Http;

use App\Http\Data\DialogReferenceData;
use Domain\Tags\Http\Dialogs\JoinTagDialog;
use Domain\Tags\Models\Tag;
use Domain\Tags\Tests\Support\SeedsTags;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JoinTagDialog::class)]
final class JoinTagDialogTest extends EngineTestCase
{
    use SeedsTags;

    public function test_each_other_tag_says_how_many_records_it_has_after_the_join_which_leads_to_its_page(): void
    {
        $this->actor();

        $bookmark = $this->bookmarkReference();
        $tag = $this->tag('parcels', $bookmark, $this->bookmarkReference());
        $delivery = $this->tag('delivery', $bookmark, $this->bookmarkReference(), $this->bookmarkReference(title: 'Another'));

        $content = $this->assertDialog(
            '/tags',
            DialogReferenceData::forRecord(JoinTagDialog::class, $tag->id),
            fn (AssertableInertia $dialog) => $dialog
                ->where('dialog.count', 2)
                ->has('dialog.choices', 1)
                ->where('dialog.choices.0.name', 'delivery')
                ->where('dialog.choices.0.count', 3)
                ->where('dialog.choices.0.joinedCount', 4),
        );

        $this->from(route('tags.show', $tag->id))
            ->post($content['choices'][0]['joinHref'])
            ->assertRedirect(route('tags.show', $delivery->id));

        $this->assertSame(4, Tag::query()->sole()->taggedRecords()->count());
    }
}
