<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use Domain\Terminals\Http\Controllers\OfferMachineController;
use Domain\Terminals\Models\Machine;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

#[TestSubject(OfferMachineController::class)]
final class OfferMachineControllerTest extends EngineTestCase
{
    use SwitchesPages;

    public function test_a_user_goes_back_to_the_page_with_a_new_line(): void
    {
        $owner = $this->actor();

        $this->from('/settings/machines')->post('/settings/machines/line')->assertRedirect('/settings/machines');

        $this->assertTrue(Machine::query()->waitingOnLine()->forActor($owner)->exists());
    }

    public function test_the_answer_to_the_press_holds_the_new_line(): void
    {
        config(['app.url' => 'https://journal.example']);
        $this->actor();
        $shown = $this->openWhole('/settings/machines');

        $sent = $this->press($shown, 'post', '/settings/machines/line')->json();

        $this->assertSame('/settings/machines', $sent['url']);
        $this->assertStringStartsWith('curl -fsSL https://journal.example/install/', $sent['props']['line']['command']);
    }

    public function test_a_visitor_cannot_make_a_connection_line(): void
    {
        $this->withExceptionHandling();

        $this->post('/settings/machines/line')->assertRedirect(route('login'));

        $this->assertSame(0, Machine::query()->count());
    }
}
