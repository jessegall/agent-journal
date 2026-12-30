<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Enums\CodeTheme;
use App\Engine\Settings\Settings;
use App\Http\Controllers\Settings\UpdateSettingController;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(UpdateSettingController::class)]
final class UpdateSettingControllerTest extends TestDomainTestCase
{
    public function test_a_post_gives_the_setting_its_value_and_goes_back(): void
    {
        $this->actingOwner();

        $response = $this->from('/settings')->post('/settings/boxes.label_prefix', ['value' => 'Rack']);

        $response->assertRedirect('/settings');
        $this->assertSame('Rack', $this->app->make(Settings::class)->textOf('boxes.label_prefix'));
    }

    public function test_a_member_chooses_the_theme_of_code(): void
    {
        $this->actor();

        $this->post('/settings/'.CodeTheme::SETTING, ['value' => CodeTheme::Darcula->value])->assertRedirect();

        $this->assertSame(CodeTheme::Darcula->value, $this->app->make(Settings::class)->textOf(CodeTheme::SETTING));
    }

    public function test_a_member_changes_no_setting_and_starts_no_update(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->post('/settings/boxes.label_prefix', ['value' => 'Rack'])->assertNotFound();
        $this->post('/settings/boxes.label_prefix/reset')->assertNotFound();
        $this->post(route('settings.updates.request'))->assertNotFound();

        $this->assertDatabaseMissing('setting_values', ['key' => 'boxes.label_prefix']);
    }
}
