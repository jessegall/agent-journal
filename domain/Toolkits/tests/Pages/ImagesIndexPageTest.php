<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Pages;

use Domain\Toolkits\Http\Pages\ImagesIndexPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ImagesIndexPage::class)]
final class ImagesIndexPageTest extends EngineTestCase
{
    public function test_the_images_show_in_the_list_and_only_to_who_signed_in(): void
    {
        $this->actor();

        $this->get('/images')->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('navigationCurrent.0', 'toolkits.images.index')
            ->has('results.items'));

        $this->signOut();
        $this->withExceptionHandling();

        $this->get('/images')->assertRedirect(route('login'));
    }
}
