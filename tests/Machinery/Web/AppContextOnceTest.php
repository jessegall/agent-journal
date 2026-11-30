<?php

declare(strict_types=1);

namespace Tests\Machinery\Web;

use App\Accounts\Commands\SetStartDefaults\SetStartDefaultsCommand;
use App\Http\Controllers\RenameAccountController;
use App\Models\Accounts\Account;
use App\Web\AppContextFreshness;
use App\Web\Data\AppContextData;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Inertia\OnceProp;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The app context's slow-changing parts, the drivers, the installation and the accounts a start may run on, come once
 * with the first page and are kept by the browser; a route that changes them has them sent again on the page it leads
 * to.
 */
#[TestsMachinery(AppContextFreshness::class)]
final class AppContextOnceTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_app_context_comes_with_the_first_page_kept_under_the_viewers_own_keys(): void
    {
        $this->journal->owner()->installProfiles();
        $owner = $this->journal->ownerUser()->id;

        $response = $this->actingAs($this->journal->ownerUser())->get(route('home'));
        // The page as the browser gets it: Inertia's assert leaves out the list of what the browser keeps.
        $page = json_decode((string) json_encode($response->viewData('page')), true);

        $this->assertSame(
            [true, true, 'drivers', 'installation'],
            [
                array_key_exists('drivers', $page['props']),
                array_key_exists('startAccounts', $page['props']),
                $page['onceProps']["drivers.owner.{$owner}"]['prop'],
                $page['onceProps']["installation.owner.{$owner}"]['prop'],
            ],
        );
        $this->assertNotEmpty($page['props']['startAccounts'][0]['defaultModel']);
    }

    public function test_each_start_account_carries_its_new_chat_default_model_and_effort(): void
    {
        $this->journal->owner()->installProfiles()->chooseActiveAccount('claude-code', 'Work');
        $account = Account::query()->where('label', 'Work')->sole();
        $this->journal->asOwner(new SetStartDefaultsCommand($account->id, true, 'sonnet', 'high'));

        $startAccounts = $this->actingAs($this->journal->ownerUser())->get(route('home'))->inertiaProps('startAccounts');
        $claudeCode = collect($startAccounts)->firstWhere('driver', 'claude-code');

        $this->assertSame(
            [[true, 'sonnet', 'high']],
            array_map(
                fn (array $each) => [$each['isStartDefault'], $each['startModel'], $each['startEffort']],
                $claudeCode['accounts'],
            ),
        );
    }

    public function test_after_a_route_that_changes_it_the_next_page_sends_it_again(): void
    {
        $this->journal->owner()->installProfiles();
        $next = Request::create('/');
        $next->setLaravelSession($this->app->make('session.store'));
        $next->session()->put('journal.app-context-stale', true);
        $this->app->instance('request', $next);

        $drivers = AppContextData::from()->toArray()['drivers'];

        $this->assertInstanceOf(OnceProp::class, $drivers);
        $this->assertTrue($drivers->shouldBeRefreshed());
    }

    public function test_a_route_marked_as_changing_the_app_context_makes_it_stale_now_and_on_the_next_page(): void
    {
        $request = Request::create('/accounts/rename', 'POST');
        $request->setLaravelSession($this->app->make('session.store'));
        $route = new Route('POST', '/accounts/rename', ['uses' => RenameAccountController::class]);
        $request->setRouteResolver(fn () => $route);
        $freshness = $this->app->make(AppContextFreshness::class);

        $freshness->noteChange($request);
        $next = Request::create('/');
        $next->setLaravelSession($this->app->make('session.store'));

        $this->assertSame([true, true], [$freshness->isStale($request), $freshness->isStale($next)]);
    }
}
