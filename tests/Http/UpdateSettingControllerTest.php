<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Settings;
use App\Engine\Testing\Attributes\Tests;
use App\Http\Controllers\Settings\UpdateSettingController;
use EngineTests\TestDomainTestCase;

#[Tests(UpdateSettingController::class)]
final class UpdateSettingControllerTest extends TestDomainTestCase
{
    public function test_a_post_gives_the_setting_its_value_and_goes_back(): void
    {
        $this->actor();

        $response = $this->from('/settings')->post('/settings/shelves.label_prefix', ['value' => 'Rack']);

        $response->assertRedirect('/settings');
        $this->assertSame('Rack', $this->app->make(Settings::class)->textOf('shelves.label_prefix'));
    }
}
