<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Http;

use Domain\Tags\Http\TagLineExtension;
use Domain\Tags\TagsDomain;
use Domain\Tags\Tests\Support\SeedsTags;
use Domain\Tags\Tests\Support\SwitchesDomainsOff;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(TagLineExtension::class)]
final class TagLineExtensionTest extends EngineTestCase
{
    use SeedsTags;
    use SwitchesDomainsOff;

    public function test_a_record_shows_its_tags_under_the_title_and_takes_one_more_there(): void
    {
        $this->actor();

        $task = $this->task();
        $stock = $this->tag('stock', $task);
        $prices = $this->tag('prices', $task);

        $this->tag('another subject', $this->task('Another task'));

        $address = route('tasks.show', Str::after($task, ':'));

        $page = $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->has('reader.titleExtensions.0.tags', 2)
            ->where('reader.titleExtensions.0.tags.0.name', 'stock')
            ->where('reader.titleExtensions.0.tags.1.href', route('tags.show', $prices->id)));

        $line = $page->inertiaProps('reader.titleExtensions.0');

        $this->from($address)
            ->post($line['addHref'], [
                'records' => [$task],
                'names' => ['front end'],
            ])
            ->assertRedirect($address);

        $this->from($address)->post($line['tags'][0]['removeHref'])->assertRedirect($address);

        $this->assertDatabaseMissing('tagged_records', ['tag_id' => $stock->id]);
        $this->assertDatabaseHas('tags', ['name' => 'front end']);
    }

    public function test_a_document_shows_them_on_the_page_its_text_is_written_on(): void
    {
        $this->actor();

        $document = $this->document();

        $this->tag('stock', $document);

        $this->get(route('documents.show', Str::after($document, ':')))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('titleExtensions.0.tags.0.name', 'stock'));
    }

    public function test_with_tags_off_a_record_and_its_list_go_on_without(): void
    {
        $this->actor();

        $task = $this->task();

        $this->tag('stock', $task);

        $this->switchOff(TagsDomain::class);

        $this->get(route('tasks.show', Str::after($task, ':')))->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('reader.titleExtensions')
            ->has('results.items', 1)
            ->where('filters.groups', fn ($groups): bool => ! $groups->contains('title', __('tags.filter.title'))));
    }
}
