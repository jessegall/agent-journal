<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use Domain\Plugins\Http\Pages\PluginAddGitPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(PluginAddGitPage::class)]
final class PluginAddGitPageTest extends PluginPageTestCase
{
    public function test_it_opens_with_its_way_chosen(): void
    {
        $this->get('/plugins/add/git')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plugins/AddGit')
            ->where('ways.1.label', __('plugins.sources.git'))
            ->where('ways.1.isChosen', true)
            ->where('stageHref', route('plugins.releases.store'))
            ->etc());
    }
}
