<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Http\Components\Page\Page;
use App\Support\ClientDeclarations;
use ReflectionClass;

final class PageHierarchyTest extends TestCase
{
    public function test_every_registered_page_is_concrete_and_lives_in_its_owners_http_pages(): void
    {
        foreach ($this->app->make(ClientDeclarations::class)->drawnPages() as $page) {
            $type = new ReflectionClass($page->surface->type);
            $this->assertTrue($type->isFinal(), $page->key);
            $this->assertTrue($type->isSubclassOf(Page::class), $page->key);
            $this->assertStringContainsString('\\Http\\Pages\\', $type->getName(), $page->key);
            $this->assertTrue($page->owner->owns($type->getName()), $page->key);
        }
    }
}
