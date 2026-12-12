<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Settings;
use App\Engine\Testing\Attributes\Tests;
use App\Http\Controllers\Settings\ResetSettingController;
use Tests\Engine\TestDomainTestCase;

#[Tests(ResetSettingController::class)]
final class ResetSettingControllerTest extends TestDomainTestCase
{
    public function test_a_post_sets_the_setting_back_to_its_default(): void
    {
        $this->actor();
        $this->post('/settings/boxes.label_prefix', ['value' => 'Rack']);

        $this->from('/settings')->post('/settings/boxes.label_prefix/reset')->assertRedirect('/settings');

        $this->assertSame('Box', $this->app->make(Settings::class)->textOf('boxes.label_prefix'));
    }
}
