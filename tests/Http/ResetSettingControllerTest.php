<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Settings;
use App\Engine\Testing\Attributes\Tests;
use App\Http\Controllers\Settings\ResetSettingController;
use EngineTests\TestDomainTestCase;

#[Tests(ResetSettingController::class)]
final class ResetSettingControllerTest extends TestDomainTestCase
{
    public function test_a_post_sets_the_setting_back_to_its_default(): void
    {
        $this->actor();
        $this->post('/settings/shelves.label_prefix', ['value' => 'Rack']);

        $this->from('/settings')->post('/settings/shelves.label_prefix/reset')->assertRedirect('/settings');

        $this->assertSame('Shelf', $this->app->make(Settings::class)->textOf('shelves.label_prefix'));
    }
}
