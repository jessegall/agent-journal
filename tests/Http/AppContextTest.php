<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Http\AppContext\AppContextData;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tests\Engine\TestDomainTestCase;

#[Tests(AppContextData::class)]
final class AppContextTest extends TestDomainTestCase
{
    public function test_a_signed_in_page_receives_the_whole_app_context(): void
    {
        $user = new User();

        $user->name = 'Ada';
        $user->email = 'ada@example.com';
        $user->password = 'secret-words';

        $user->save();

        $this->actingAs($user)->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('installation.name')
            ->where('installation.versionLabel', __('core.app_context.installation.version_label', ['version' => '6']))
            ->where('viewer.name', 'Ada')
            ->where('shell.accountMenu.key', 'account')
            ->where('shell.accountMenu.groups.0.key', 'scheme')
            ->where('shell.accountMenu.groups.0.items.0.action.scheme', 'system')
            ->where('shell.accountMenu.groups.0.items.2.action.scheme', 'dark')
            ->where('shell.accountMenu.groups.1.items.0.action.type', 'full-screen')
            ->where('shell.accountMenu.groups.1.items.1.action.type', 'keyboard-help')
            ->where('shell.accountMenu.groups.2.items.0.action.type', 'page')
            ->where('shell.accountMenu.groups.2.items.0.action.page.method', 'post')
            ->where('shell.accountMenu.groups.2.items.0.action.page.href', route('logout', absolute: false))
            ->has('navigation.items'));
    }

    public function test_a_page_below_an_item_keeps_that_item_current(): void
    {
        $user = new User();

        $user->name = 'Ada';
        $user->email = 'ada@example.com';
        $user->password = 'secret-words';

        $user->save();

        $this->actingAs($user)->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('navigation.current.0', 'settings'));
    }
}
