<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Http\Controllers\CancelLocalProjectSetupController;
use Domain\Projects\Models\Project;

#[Tests(CancelLocalProjectSetupController::class)]
final class CancelLocalProjectSetupControllerTest extends EngineTestCase
{
    public function test_cancel_withdraws_the_project_that_waits_on_its_folder_and_its_command(): void
    {
        $this->actor();

        $this->post('/setup/local', [
            'next' => '/chats/new',
            'startsChat' => true,
        ]);

        $this->from('/chats/new')->delete('/setup/local')->assertRedirect('/chats/new');

        $this->assertSame(0, Project::query()->count());
        $this->assertNull(session('setup.project'));
    }
}
