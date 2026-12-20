<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Http\Data\CreationOptionData;
use Closure;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Lists the actions of every described service for a profile to choose from.
 */
final readonly class ActionOptionReader
{
    /**
     * The actions the test keeps, each with the name of its service.
     *
     * @param  Closure(IntegrationActionData): bool  $isOffered
     * @return list<CreationOptionData>
     */
    public function options(Closure $isOffered): array
    {
        $options = [];

        foreach (IntegrationAccount::query()->described()->get() as $account) {
            foreach (array_filter($account->describedDefinition()->actions, $isOffered) as $action) {
                $reference = new ActionReference($account->id, $action->version, $action->key);

                $options[] = CreationOptionData::from([
                    'value' => $reference->text(),
                    'label' => "{$account->service_name}: {$action->label}",
                ]);
            }
        }

        return $options;
    }
}
