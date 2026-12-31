<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\Settings\OpenDomainSettingsController;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenDomainSettingsController::class)]
final class OpenDomainSettingsControllerTest extends EngineTestCase
{
    public function test_an_address_that_names_a_domain_leads_to_its_settings(): void
    {
        $this->actor();

        $this->get('/settings/memory')->assertRedirect(route('settings.domains.show', 'memory'));
    }

    public function test_a_page_of_the_settings_comes_before_it(): void
    {
        $this->actor();

        $this->get('/settings/machines')->assertOk();
        $this->get('/settings/resources')->assertOk();
    }

    public function test_a_name_of_nothing_is_not_found(): void
    {
        $this->withExceptionHandling();

        $this->actor();

        $this->get('/settings/nothing-here')->assertNotFound();
    }
}
