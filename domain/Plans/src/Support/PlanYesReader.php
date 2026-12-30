<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Search\Contracts\SearchableRecord;
use Carbon\CarbonImmutable;
use Domain\Plans\Data\PlanYesData;
use Domain\Plans\Models\AheadApproval;
use Domain\Plans\Models\Plan;
use Illuminate\Support\Carbon;

/**
 * Reads whose yes given ahead approved a plan, as the one who looks may see it.
 */
final readonly class PlanYesReader
{
    public function __construct(private ActorNameReader $names, private RecordTypeRegistry $records) {}

    /**
     * The yes that approved the plan; none for a plan a user approved on the spot, or nobody did.
     *
     * @param  Plan  $plan
     * @return Option<PlanYesData>
     */
    public function yesOf(Plan $plan): Option
    {
        foreach ($plan->approval_id as $approvalId) {
            foreach (Option::fromValue(AheadApproval::query()->find($approvalId)) as $approval) {
                return new Some($this->dataOf($approval));
            }
        }

        return new None();
    }

    /**
     * The yes with the name of its user, its times and, while it can be seen, the record it was about.
     */
    private function dataOf(AheadApproval $approval): PlanYesData
    {
        $name = $this->names->nameOrGone($approval->ownerActorId()->getOrElse(''));
        $record = $this->recordOf($approval);

        return new PlanYesData(
            __('plans.yes.approved_ahead_by', ['name' => $name]),
            CarbonImmutable::instance($approval->created_at)->toAtomString(),
            __('plans.yes.with'),
            $record->map(static fn (SearchableRecord $found): string => $found->searchHit()->title),
            $record->flatMap($this->addressOf(...)),
            __('plans.yes.taken_back'),
            Option::fromValue($approval->withdrawn_at)->map(self::atomOf(...)),
        );
    }

    /**
     * The record the yes is about, while the one who looks may see it and it has a name.
     *
     * @param  AheadApproval  $approval
     * @return Option<SearchableRecord>
     */
    private function recordOf(AheadApproval $approval): Option
    {
        foreach ($this->records->findShownRecord($approval->subject()) as $record) {
            if ($record instanceof SearchableRecord) {
                return new Some($record);
            }
        }

        return new None();
    }

    /**
     * The page of the record, if it has one.
     *
     * @param  SearchableRecord  $record
     * @return Option<string>
     */
    private function addressOf(SearchableRecord $record): Option
    {
        if (! $record instanceof AddressedRecord) {
            return new None();
        }

        return new Some($record->address());
    }

    /**
     * The moment as a page reads it.
     */
    private static function atomOf(Carbon $at): string
    {
        return $at->toAtomString();
    }
}
