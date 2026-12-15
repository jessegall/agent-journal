<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Http\Pages\Settings\SettingsPage;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tests\Engine\TestDomainTestCase;

#[Tests(SettingsPage::class)]
final class SettingsPageTest extends TestDomainTestCase
{
    public function test_every_declared_setting_shows_in_its_group_with_its_value(): void
    {
        $this->actingAs($this->user())->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('groups.0.title', 'Boxes')
            ->where('groups.0.settings.0.key', 'boxes.label_prefix')
            ->where('groups.0.settings.0.value', 'Box')
            ->where('searchLabel', __('core.pages.settings.search_label'))
            ->where('noMatchText', __('core.pages.settings.no_match_text')));
    }

    private function user(): User
    {
        $user = new User();

        $user->name = 'Ada';
        $user->email = 'ada@example.com';
        $user->password = 'secret-words';

        $user->save();

        return $user;
    }
}
