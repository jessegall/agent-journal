<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Commands;

use Domain\Tags\Commands\DeleteTag\DeleteTagCommand;
use Domain\Tags\Tests\Support\SeedsTags;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(DeleteTagCommand::class)]
final class DeleteTagTest extends EngineTestCase
{
    use OpensRecordMenus;
    use SeedsTags;

    public function test_the_records_stay_without_the_tag_and_its_page_leads_back_to_the_list(): void
    {
        $this->actor();

        $bookmark = $this->bookmarkReference();
        $tag = $this->tag('parcels', $bookmark, $this->bookmarkReference());
        $prices = $this->tag('prices', $bookmark);
        $address = route('tags.show', $tag->id);

        $groups = $this->menuOn($this->get($address))['groups'];
        $delete = array_last($groups)['items'][0]['action']['page'];

        $this->assertSame(trans_choice('tags.actions.delete_line', 2), $delete['confirmLine']);

        $this->from($address)
            ->post($delete['href'])
            ->assertRedirect(route('tags.index'));

        $this->assertDatabaseCount('fixture_bookmarks', 2);
        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
        $this->assertSame([$prices->id], $this->tagIdsOf($bookmark));

        $this->withExceptionHandling()->get($address)->assertNotFound();
    }
}
