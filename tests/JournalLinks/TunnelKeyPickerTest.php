<?php

declare(strict_types=1);

namespace Tests\JournalLinks;

use Domain\JournalLinks\Http\Pages\TunnelsPage;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TunnelsPage::class)]
final class TunnelKeyPickerTest extends EngineTestCase
{
    use SeedsJournalTunnels;

    public function test_the_key_of_a_service_can_be_one_of_the_saved_secrets(): void
    {
        $this->actingOwner();

        $this->get('/settings/tunnels')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.services.1.form.keyPicker.path', 'exports/SecretPicker')
            ->etc());
    }
}
