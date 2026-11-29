<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Web\Creation\PageFactory;
use App\Web\Creation\WindowFactory;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\ChatWindowData;
use Domain\Chat\Http\Pages\ChatPageData;
use Domain\Chat\Http\Windows\ChatWindowBuilder;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the chat page.
 */
#[TestsRoute('GET', 'chat.conversation')]
final class ConversationGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_chat_address_and_home_window_register_distinct_products(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $windows = $this->app->make(WindowFactory::class);
        $pages = $this->app->make(PageFactory::class);

        $this->assertSame(ChatWindowBuilder::class, $windows->builderFor(ChatWindowData::class));
        $this->assertFalse($windows->hasBuilderFor(ChatPageData::class));
        $this->assertFalse($pages->hasBuilderFor(ChatWindowData::class));

        $window = $windows->create(ChatWindowData::class, Request::create('/'));
        $this->assertSame(ChatWindowData::class, $window::class);
        $this->assertSame([], $window->agents);

        $this->actingAs($journal->ownerUser())->get(route('chat.conversation'))->assertInertia(
            fn (AssertableInertia $page) => $page->component('layout/DeclaredLayout')
                ->where('page.status', 'ready')
                ->where('page.data.root.style', 'full')
                ->where('page.data.root.children.0.native.component', 'chat/ChatPart')
                ->has('page.data.root.children.0.native.props.agents')
                ->missing('page.data.shown'),
        );
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User);
    }
}
