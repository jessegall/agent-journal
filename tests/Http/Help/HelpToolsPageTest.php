<?php

declare(strict_types=1);

namespace Tests\Http\Help;

use App\Http\Pages\Help\HelpToolsPage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The list of every tool.
 */
#[TestSubject(HelpToolsPage::class)]
final class HelpToolsPageTest extends EngineTestCase
{
    public function test_every_tool_stands_in_the_list_under_its_own_group(): void
    {
        $this->actor();

        $this->get('/help/tools')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('toolGroups', static fn (Collection $groups): bool => $groups->contains('key', 'journal'))
            ->where('contents.hasNames', true));
    }
}
