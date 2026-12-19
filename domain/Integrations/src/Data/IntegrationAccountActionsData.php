<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * An integration account's actions in its list item's menu and on its reader, built from the model.
 */
final class IntegrationAccountActionsData extends RecordActionsData
{
    /**
     * Approving the account's reads while they wait, cloning a repository while the account can give Git access, and
     * Disconnect last, which names who the account is
     * for before it erases the token.
     */
    public static function fromIntegrationAccount(IntegrationAccount $integrationAccount): self
    {
        $actions = self::of([])->withDeleteAction(self::disconnectOf($integrationAccount));

        if ($integrationAccount->takesTokenOnPage()) {
            $actions = $actions->withPrimaryAction(self::connectOf($integrationAccount));
        }

        if ($integrationAccount->readiness()->is(IntegrationReadiness::ApprovalNeeded)) {
            $actions = $actions->withPrimaryAction(self::approveOf($integrationAccount));
        }

        if ($integrationAccount->canClone()) {
            return self::withClone($actions, $integrationAccount);
        }

        return $actions;
    }

    /**
     * The actions with the form that clones a repository first.
     */
    private static function withClone(self $actions, IntegrationAccount $integrationAccount): self
    {
        $form = self::cloneForm($integrationAccount->asResource());

        return $actions->withPrimaryForm(__('integrations.form.clone'), $form);
    }

    /**
     * Disconnects the account once the viewer confirmed it.
     */
    private static function disconnectOf(IntegrationAccount $integrationAccount): PageActionData
    {
        $resource = $integrationAccount->asResource();
        $values = ['notice' => $resource->disconnectedNotice()];

        $confirm = __('integrations.form.disconnect.with_confirm', [
            'label' => $resource->serviceName,
            'number' => $resource->number,
            'recipient' => $integrationAccount->recipient_name,
        ]);

        return PageActionData::ofCommand(__('integrations.form.disconnect'), DeleteIntegrationAccountCommand::class, $resource->id, $values)
            ->withConfirm($confirm);
    }

    /**
     * Opens the page the account's token is pasted on.
     */
    private static function connectOf(IntegrationAccount $integrationAccount): PageActionData
    {
        $href = route('integrations.token', [
            'provider' => $integrationAccount->provider,
            'integration' => $integrationAccount->id,
        ]);

        return PageActionData::visit(__('integrations.token.submit'), $href);
    }

    /**
     * Opens the page the account's reads are approved on.
     */
    private static function approveOf(IntegrationAccount $integrationAccount): PageActionData
    {
        return PageActionData::visit(__('integrations.approve.action'), route('integrations.approve', $integrationAccount->id));
    }

    /**
     * The form that clones one of the account's repositories into a new project.
     */
    private static function cloneForm(IntegrationAccountResource $account): CreationFormData
    {
        $url = ReaderActionAddress::of(CreateRepositoryImportCommand::class, $account->id);

        return CreationFormData::of(DialogReferenceData::to(CreateRepositoryImportCommand::class), __('integrations.form.clone'), [CreationFieldData::text('repository', __('integrations.form.clone_form.label'), 'owner/name')], __('integrations.form.clone_form.submit'), $url);
    }
}
