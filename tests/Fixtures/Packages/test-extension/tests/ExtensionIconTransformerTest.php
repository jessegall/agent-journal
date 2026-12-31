<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Casts\ExtensionIconTransformer;
use App\Engine\Data\ExtensionIcon;
use App\Http\Data\ListPageItemData;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionIconTransformer::class)]
final class ExtensionIconTransformerTest extends EngineTestCase
{
    private const string ICON = 'test-extension:note';

    public function test_the_menu_the_list_and_a_link_of_the_sidebar_name_the_icon_of_the_package(): void
    {
        $this->actor();
        $this->dispatch(new CreateTestNoteCommand(CreateNoteData::new('Winter coats')));

        $this->get(route('test-notes.index'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.items.0.icon', self::ICON)
            ->where('navigation.items', static fn (Collection $items): bool => $items->contains('icon', self::ICON))
            ->where('navigationRows', static fn (Collection $items): bool => $items->flatten()->contains(self::ICON))
            ->etc());
    }

    public function test_the_icon_of_a_package_that_does_not_run_is_sent_as_that_of_a_record(): void
    {
        $item = ListPageItemData::of('1', 'Goal', new ExtensionIcon('ticket-board:goal'), '/goals');

        $this->assertSame('records', $item->toArray()['icon']);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
