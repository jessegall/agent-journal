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
use App\Http\Dialogs\Contracts\PageDialog;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Commands\RenameIntegrationAccount\RenameIntegrationAccountCommand;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Dialogs\ReadApprovalDialog;
use Domain\Integrations\Http\Dialogs\ServiceSourceDialog;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Domain\Integrations\Support\VersionControlFinder;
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

        if ($integrationAccount->canClone()) {
            return self::withClone($actions, $integrationAccount);
        }

        return $actions;
    }

    /**
     * What only the owner of the account can do: name it, end its connection, and approve what it offers or give it a
     * new token; nothing for anyone else.
     */
    private static function ofOwner(IntegrationAccount $integrationAccount): self
    {
        $viewer = Container::getInstance()->make(CurrentActor::class)->actor();

        if (! $integrationAccount->isOwnedBy($viewer)) {
            return self::of([]);
        }

        $actions = self::of(self::keyEndingOf($integrationAccount))
            ->withForm(__('core.frontend.words.rename'), self::renameForm($integrationAccount))
            ->withDeleteAction(self::disconnectOf($integrationAccount));

        if ($integrationAccount->describedService instanceof DescribedService) {
            $replace = self::openingOf(
                __('integrations.source.replace'),
                ServiceSourceDialog::class,
                $integrationAccount,
            );

            return self::withSignInAgain($actions->withAction($replace), $integrationAccount);
        }

        if ($integrationAccount->readiness()->is(IntegrationReadiness::ApprovalNeeded)) {
            $approve = self::openingOf(
                __('integrations.approve.action'),
                ReadApprovalDialog::class,
                $integrationAccount,
            );

            return $actions->withPrimaryAction($approve);
        }

        if ($integrationAccount->takesNewToken()) {
            $replace = self::openingOf(
                __('integrations.new_token.title'),
                ReadApprovalDialog::class,
                $integrationAccount,
            );

            return $actions->withAction($replace);
        }

        return $actions;
    }

    /**
     * The actions with signing in again first, once the service refused the saved key.
     */
    private static function withSignInAgain(self $actions, IntegrationAccount $integrationAccount): self
    {
        if ($integrationAccount->readiness()->isNot(IntegrationReadiness::SignInRefused)) {
            return $actions;
        }

        return $actions->withPrimaryAction(PageActionData::post(
            __('integrations.service_sign_in.sign_in'),
            route('integrations.sign-in-again', $integrationAccount->id),
        ));
    }

    /**
     * The form that gives the account another name, filled with the one it goes by.
     */
    private static function renameForm(IntegrationAccount $integrationAccount): CreationFormData
    {
        return CreationFormData::renameThrough(
            $integrationAccount->shortName(),
            'name',
            RenameIntegrationAccountCommand::class,
            $integrationAccount->id,
        );
    }

    /**
     * The actions with the one that clones a repository first: from the list of the account's repositories at GitHub, by
     * its name at another service.
     */
    private static function withClone(self $actions, IntegrationAccount $integrationAccount): self
    {
        if ($integrationAccount->isOfGithub()) {
            return $actions->withPrimaryAction(PageActionData::post(
                __('integrations.form.clone'),
                route('setup.connect.github.account.choose', $integrationAccount->id),
            ));
        }

        $form = self::cloneForm($integrationAccount->asResource());

        return $actions->withPrimaryForm(__('integrations.form.clone'), $form);
    }

    /**
     * Disconnects the account and has its service end the token, once the viewer confirmed it; none at a service that
     * ends no tokens.
     *
     * @param  IntegrationAccount  $integrationAccount
     * @return list<PageActionData>
     */
    private static function keyEndingOf(IntegrationAccount $integrationAccount): array
    {
        $services = Container::getInstance()->make(VersionControlFinder::class);

        if (! $services->endsKeysAt($integrationAccount->provider)) {
            return [];
        }

        $resource = $integrationAccount->asResource();

        $values = [
            'notice' => $resource->disconnectedNotice(),
            'endsKey' => true,
        ];

        $action = PageActionData::ofCommand(
            __('integrations.form.disconnect_ending'),
            DeleteIntegrationAccountCommand::class,
            $resource->id,
            $values,
        );

        return [
            $action
                ->withConfirm(__('integrations.form.disconnect_ending.confirm', [
                    'label' => $integrationAccount->displayName(),
                ]))
                ->withConfirmLine(__('integrations.form.disconnect_ending.line'))
                ->removing($resource->id)
                ->asDangerous(),
        ];
    }

    /**
     * Disconnects the account once the viewer confirmed it.
     */
    private static function disconnectOf(IntegrationAccount $integrationAccount): PageActionData
    {
        $resource = $integrationAccount->asResource();
        $values = ['notice' => $resource->disconnectedNotice()];

        $confirm = __('integrations.form.disconnect.with_confirm', [
            'label' => $integrationAccount->displayName(),
            'number' => $resource->number,
            'recipient' => $integrationAccount->recipient_name,
        ]);

        return PageActionData::ofCommand(
            __('integrations.form.disconnect'),
            DeleteIntegrationAccountCommand::class,
            $resource->id,
            $values,
        )
            ->withConfirm($confirm)
            ->asDangerous()
            ->removing($resource->id);
    }

    /**
     * Opens a dialog about the account.
     *
     * @param  string  $label
     * @param  class-string<PageDialog>  $dialog
     * @param  IntegrationAccount  $account
     * @return PageActionData
     */
    private static function openingOf(string $label, string $dialog, IntegrationAccount $account): PageActionData
    {
        return PageActionData::dialog($label, DialogReferenceData::forRecord($dialog, $account->id));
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
