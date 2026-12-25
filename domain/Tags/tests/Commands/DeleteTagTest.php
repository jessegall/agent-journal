<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Commands;

use Domain\Tags\Commands\DeleteTag\DeleteTagCommand;
use Domain\Tags\Tests\Support\SeedsTags;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteTagCommand::class)]
final class DeleteTagTest extends EngineTestCase
{
    use SeedsTags;

    public function test_the_records_stay_without_the_tag_and_its_page_leads_back_to_the_list(): void
    {
        $this->actor();

        $task = $this->task();
        $tag = $this->tag('parcels', $task, $this->document());
        $prices = $this->tag('prices', $task);
        $address = route('tags.show', $tag->id);

        $groups = $this->get($address)->inertiaProps('reader.menu.groups');
        $delete = array_last($groups)['items'][0]['action']['page'];

        $this->assertSame(trans_choice('tags.actions.delete_line', 2), $delete['confirmLine']);

        $this->from($address)
            ->post($delete['href'])
            ->assertRedirect(route('tags.index'));

        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseCount('documents', 1);
        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
        $this->assertSame([$prices->id], $this->tagIdsOf($task));

        $this->withExceptionHandling()->get($address)->assertNotFound();
    }
}
