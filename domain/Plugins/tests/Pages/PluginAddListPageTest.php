<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use Domain\Plugins\Http\Pages\PluginAddListPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(PluginAddListPage::class)]
final class PluginAddListPageTest extends PluginPageTestCase
{
    public function test_it_reads_nothing_until_an_address_is_given(): void
    {
        $this->get('/plugins/add/list')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plugins/AddList')
            ->where('address', null)
            ->where('listing.offers', [])
            ->where('listing.refusal', null)
            ->etc());
    }

    public function test_an_address_without_https_is_refused_on_the_page(): void
    {
        $this->get('/plugins/add/list?address=http://plugins.example.com/list.json')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('listing.offers', [])
                ->where('listing.refusal.title', __('plugins.refusals.not_https'))
                ->etc());
    }
}
