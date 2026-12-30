<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Http;

use Domain\Notes\Http\Extensions\NewNoteSpotlight;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NewNoteSpotlight::class)]
final class NewNoteSpotlightTest extends EngineTestCase
{
    public function test_the_spotlight_offers_it_under_its_name(): void
    {
        $this->actor();

        [$line] = $this->app->make(NewNoteSpotlight::class)->items();

        $this->assertSame(__('notes.actions.label'), $line->item->label);
        $this->assertSame('words', $line->item->action->get()->type);

        $form = $line->form->get();

        $this->assertTrue($line->takesWords);
        $this->assertSame('title', $line->item->action->get()->field);
        $this->assertContains('title', array_column($form->fields, 'name'));
        $this->assertSame($form->dialog->key, $line->item->action->get()->page->dialog->get()->key);
    }
}
