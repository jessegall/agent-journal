<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Http\Pages\DesignSystemNewPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DesignSystemNewPage::class)]
final class DesignSystemNewPageTest extends EngineTestCase
{
    public function test_the_page_says_where_a_zip_is_checked_and_made(): void
    {
        $this->actor();

        $this->get(route('artifacts.design_systems.new'))->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('artifacts/NewDesignSystem')
                ->where('checkHref', route('artifacts.design_systems.check'))
                ->where('createHref', route('artifacts.design_systems.create')),
        );
    }
}
