<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\IntegrationFormFactory;
use Domain\Integrations\Models\IntegrationAccount;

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
        $resource = $integrationAccount->asResource();

        $confirm = __('integrations.form.disconnect.with_confirm', [
            'label' => $resource->serviceName,
            'number' => $resource->number,
            'recipient' => $integrationAccount->recipient_name,
        ]);

        $values = ['notice' => $resource->disconnectedNotice()];

        $disconnect = PageActionData::ofCommand(__('integrations.form.disconnect'), DeleteIntegrationAccountCommand::class, $resource->id, $values)
            ->withConfirm($confirm);

        $actions = self::of([])->withDeleteAction($disconnect);

        if ($integrationAccount->takesTokenOnPage()) {
            $href = route('integrations.token', [
                'provider' => $integrationAccount->provider,
                'integration' => $resource->id,
            ]);

            $connect = PageActionData::visit(__('integrations.token.submit'), $href);

            $actions = $actions->withPrimaryAction($connect);
        }

        if ($integrationAccount->readiness()->is(IntegrationReadiness::ApprovalNeeded)) {
            $approve = PageActionData::visit(__('integrations.approve.action'), route('integrations.approve', $resource->id));

            $actions = $actions->withPrimaryAction($approve);
        }

        if ($integrationAccount->canClone()) {
            $form = IntegrationFormFactory::cloneForm($resource);

            return $actions->withPrimaryForm(__('integrations.form.clone'), $form);
        }

        return $actions;
    }
}
