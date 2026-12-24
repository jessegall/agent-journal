<?php

declare(strict_types=1);

namespace Domain\Integrations\Automation;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Automation\AutomationDomain;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;

/**
 * Finds the accounts an automation names: by the account itself, or by the proposal of an agent that became one.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class NamedAccountFinder
{
    /**
     * The id of the account behind each of the references; one that names no account, or a proposal nobody approved
     * yet, is left out.
     *
     * @param  list<string>  $references
     * @return array<string, string>
     */
    public function idsOf(array $references): array
    {
        $ids = self::idsNaming(IntegrationAccount::class, $references);
        $proposalIds = self::idsNaming(IntegrationProposal::class, $references);

        if ($proposalIds === []) {
            return $ids;
        }

        $approved = IntegrationProposal::query()->whereKey(array_values($proposalIds))->approved()
            ->with('service')
            ->get()
            ->keyBy('id');

        foreach ($proposalIds as $reference => $proposalId) {
            $accountId = $approved->get($proposalId)?->service?->account_id;

            if ($accountId !== null) {
                $ids[$reference] = $accountId;
            }
        }

        return $ids;
    }

    /**
     * The ids of the records of the class among the references, each by its reference.
     *
     * @param  class-string<IntegrationAccount|IntegrationProposal>  $class
     * @param  list<string>  $references
     * @return array<string, string>
     */
    public static function idsNaming(string $class, array $references): array
    {
        $ids = [];

        foreach ($references as $reference) {
            $named = RecordReference::findInText($reference)
                ->filter(static fn (RecordReference $one): bool => $one->isOf($class) && $one->toText() === $reference);

            foreach ($named as $one) {
                $ids[$reference] = $one->id;
            }
        }

        return $ids;
    }
}
