<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Http\Dialogs\AddIntegrationDialog;
use Domain\Integrations\Http\Dialogs\GithubProjectDialog;
use Domain\Integrations\Http\Dialogs\GitlabDialog;
use Domain\Integrations\Http\Dialogs\GitServerDialog;
use Domain\Integrations\Http\Dialogs\SentryDialog;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AddIntegrationDialog::class)]
final class AddIntegrationDialogTest extends EngineTestCase
{
    public function test_each_service_is_a_card_that_starts_connecting_it(): void
    {
        $this->actor();

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            AddIntegrationDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.dialogTitle', __('integrations.actions.label'))
            ->where('dialog.step.owner', null)
            ->where('dialog.step.path', 'components/dialog/DialogChoice')
            ->has('dialog.choice.layout.options', 6)
            ->where(
                'dialog.choice.layout.options.0.dialog.key',
                DialogReferenceData::to(GithubProjectDialog::class)->key,
            )
            ->where('dialog.choice.layout.options.1.dialog.key', DialogReferenceData::to(GitlabDialog::class)->key)
            ->where('dialog.choice.layout.options.2.dialog.key', DialogReferenceData::to(GitServerDialog::class)->key)
            ->where('dialog.choice.layout.options.3.dialog.key', DialogReferenceData::to(SentryDialog::class)->key)
            ->where('dialog.choice.layout.options.4.dialog.recordId', IntegrationSource::OpenApi->value)
            ->where('dialog.choice.layout.options.5.dialog.recordId', IntegrationSource::Mcp->value));
    }
}
