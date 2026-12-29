<?php

declare(strict_types=1);

namespace Tests\Tasks;

use App\Http\Data\DialogReferenceData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Http\Dialogs\NewTaskDialog;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NewTaskDialog::class)]
final class NewTaskDraftTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_form_says_where_an_agent_drafts_it(): void
    {
        $this->codexAccount('Agent');

        $this->assertDialog('/tasks', DialogReferenceData::to(NewTaskDialog::class), fn (AssertableInertia $page) => $page
            ->where('dialog.draftUrl', route('drafts.store'))
            ->where('dialog.fields.0.name', 'title')
            ->where('dialog.fields.1.name', 'brief')
            ->where('dialog.fields.3.name', 'holder'));
    }
}
