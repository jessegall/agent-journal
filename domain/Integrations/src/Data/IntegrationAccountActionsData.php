<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Dialogs\AccountTokenDialog;
use Domain\Integrations\Http\Dialogs\ReadApprovalDialog;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Illuminate\Container\Container;

/**
 * An integration account's actions in its list item's menu and on its reader, built from the model.
 */
final class IntegrationAccountActionsData extends RecordActionsData
{
    /**
     * Approving the account's reads while they wait, for its owner, cloning a repository while the account can give Git access, and
     * Disconnect last, for its owner too, which names
     * who the account is for before it erases the token.
     */
    public static function fromIntegrationAccount(IntegrationAccount $integrationAccount): self
    {
        $actions = self::ofOwner($integrationAccount);

        if ($integrationAccount->takesTokenOnPage()) {
            $actions = $actions->withPrimaryAction(self::connectOf($integrationAccount));
        }

        if ($integrationAccount->canClone()) {
            return self::withClone($actions, $integrationAccount);
        }

        return $actions;
    }

    /**
     * What only the owner of the account can do: end its connection, and approve what it offers; nothing for anyone else.
     */
    private static function ofOwner(IntegrationAccount $integrationAccount): self
    {
        $viewer = Container::getInstance()->make(CurrentActor::class)->actor();

        if (! $integrationAccount->isOwnedBy($viewer)) {
            return self::of([]);
        }

        $actions = self::of([])->withDeleteAction(self::disconnectOf($integrationAccount));

        if ($integrationAccount->readiness()->is(IntegrationReadiness::ApprovalNeeded)) {
            return $actions->withPrimaryAction(self::approveOf($integrationAccount));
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

        return PageActionData::ofCommand(
            __('integrations.form.disconnect'),
            DeleteIntegrationAccountCommand::class,
            $resource->id,
            $values,
        )
            ->withConfirm($confirm);
    }

    /**
     * Opens the dialog the account's token is pasted in.
     */
    private static function connectOf(IntegrationAccount $integrationAccount): PageActionData
    {
        $dialog = DialogReferenceData::forRecord(AccountTokenDialog::class, $integrationAccount->id);

        return PageActionData::dialog(__('integrations.token.submit'), $dialog);
    }

    /**
     * Opens the dialog the account's reads are approved in.
     */
    private static function approveOf(IntegrationAccount $integrationAccount): PageActionData
    {
        $dialog = DialogReferenceData::forRecord(ReadApprovalDialog::class, $integrationAccount->id);

        return PageActionData::dialog(__('integrations.approve.action'), $dialog);
    }

    /**
     * The form that clones one of the account's repositories into a new project.
     */
    private static function cloneForm(IntegrationAccountResource $account): CreationFormData
    {
        return CreationFormData::of(
            DialogReferenceData::to(CreateRepositoryImportCommand::class),
            __('integrations.form.clone'),
            [CreationFieldData::text('repository', __('integrations.form.clone_form.label'), 'owner/name')],
            __('integrations.form.clone_form.submit'),
            ReaderActionAddress::of(CreateRepositoryImportCommand::class, $account->id),
        );
    }
}
