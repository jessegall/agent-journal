<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use Domain\Plugins\Http\Pages\PluginAddFolderPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(PluginAddFolderPage::class)]
final class PluginAddFolderPageTest extends PluginPageTestCase
{
    public function test_it_opens_with_its_way_chosen(): void
    {
        $this->get('/plugins/add/folder')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plugins/AddFolder')
            ->where('ways.2.label', __('plugins.sources.folder'))
            ->where('ways.2.isChosen', true)
            ->etc());
    }
}
