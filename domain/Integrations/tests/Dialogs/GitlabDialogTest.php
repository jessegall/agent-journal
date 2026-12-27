<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Http\Dialogs\GitlabDialog;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GitlabDialog::class)]
final class GitlabDialogTest extends EngineTestCase
{
    public function test_it_takes_a_key_and_a_server(): void
    {
        $this->actor();

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            GitlabDialog::class,
        ), static fn (AssertableInertia $page) => $page
            ->where('dialog.dialogTitle', __('integrations.gitlab.title'))
            ->where('dialog.step.path', 'components/account/GitServerForm')
            ->where('dialog.signInForm.fields', static fn (Collection $fields): bool => (
                $fields->pluck('name')->all() === ['key', 'server']
            ))
            ->etc());
    }
}
