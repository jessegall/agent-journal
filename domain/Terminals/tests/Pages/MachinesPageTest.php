<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Pages;

use Domain\Terminals\Http\Pages\MachinesPage;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MachinesPage::class)]
final class MachinesPageTest extends EngineTestCase
{
    use OffersMachines;

    public function test_a_user_sees_only_their_connected_machines_and_no_secrets(): void
    {
        $this->actor();
        $this->connectedMachine('Another laptop');
        $this->actor();
        $mine = $this->connectedMachine();
        $this->offerMachine();

        $this->get('/settings/machines')->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('sectionComponent.path', 'components/machines/Machines')
            ->has('machines', 1)
            ->where('machines.0.id', $mine->id)
            ->where('machines.0.name', 'Laptop 2')
            ->where('machines.0.room.agentsAtOnce', 1)
            ->has('machines.0.changeLimit')
            ->has('machines.0.remove')
            ->missing('machines.0.keyDigest')
            ->missing('machines.0.codeDigest')
            ->etc());
    }

    public function test_a_visitor_cannot_open_machine_settings(): void
    {
        $this->withExceptionHandling();

        $this->get('/settings/machines')->assertRedirect(route('login'));
    }
}
