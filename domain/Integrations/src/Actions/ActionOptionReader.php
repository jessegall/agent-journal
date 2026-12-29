<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Http\Data\CreationOptionData;
use Closure;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Models\DescribedService;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lists the actions of every described service for a profile to choose from.
 */
#[Scoped]
#[ReadsWholeTable('it offers every described service there is', ['described_services'])]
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

        foreach ($this->services() as $service) {
            foreach (array_filter($service->definition->actions, $isOffered) as $action) {
                $reference = new ActionReference($service->account_id, $action->version, $action->key);

                $options[] = CreationOptionData::from([
                    'value' => $reference->text(),
                    'label' => "{$service->account->displayName()}: {$action->label}",
                ]);
            }
        }

        return $options;
    }

    /**
     * The described services and their accounts in the order offered on a profile.
     *
     * @return Collection<int, DescribedService>
     */
    private function services(): Collection
    {
        return once(static function (): Collection {
            $services = new Collection(DescribedService::query()->byName()->inParts());

            foreach ($services as $service) {
                $service->account->setRelation('describedService', $service);
            }

            return $services;
        });
    }
}
