<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Http;

use App\Http\Data\DialogReferenceData;
use Domain\Projects\Http\Dialogs\AddProjectDialog;
use Domain\Projects\Http\Extensions\NewProjectSpotlight;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NewProjectSpotlight::class)]
final class NewProjectSpotlightTest extends EngineTestCase
{
    public function test_the_spotlight_offers_it_under_its_name(): void
    {
        $this->actor();

        [$line] = $this->app->make(NewProjectSpotlight::class)->items();

        $this->assertSame(__('projects.actions.label'), $line->item->label);
        $this->assertSame('page', $line->item->action->get()->type);

        $key = DialogReferenceData::to(AddProjectDialog::class)->key;

        $this->assertSame($key, $line->item->action->get()->page->dialog->get()->key);
    }
}
