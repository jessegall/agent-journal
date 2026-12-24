<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Dto\ActionDifference;
use Domain\Integrations\Enums\ActionChange;
use Domain\Integrations\Enums\LineChange;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An action in the review of a change: where its request goes, whether it is new, changed or removed, and what differs.
 */
#[TypeScript]
final class ChangedActionData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  string  $request
     * @param  Option<string>  $runs  whether agents do it at once or it waits for the user; none for a removed one
     * @param  Option<string>  $change  what became of it, in a word; none for one that stayed
     * @param  bool  $isRemoved
     * @param  bool  $isOpen  whether what differs shows at first
     * @param  list<ChangedLineData>  $lines
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $request,
        public readonly Option $runs,
        public readonly Option $change,
        public readonly bool $isRemoved,
        public readonly bool $isOpen,
        #[DataCollectionOf(ChangedLineData::class)]
        public readonly array $lines,
    ) {}

    /**
     * The action beside what it was.
     */
    public static function fromActionDifference(ActionDifference $difference): self
    {
        $action = $difference->action;
        $change = $difference->change;
        $isRemoved = $change->is(ActionChange::Removed);
        $runs = $action->isRead ? 'at_once' : 'asks_you';

        return self::from([
            'key' => $action->key,
            'label' => $action->label,
            'request' => $action->request(),
            'runs' => Option::when(! $isRemoved, __("integrations.proposal_review.{$runs}")),
            'change' => Option::when($change->isNot(ActionChange::Unchanged), $change->label()),
            'isRemoved' => $isRemoved,
            'isOpen' => $change->is(ActionChange::Changed),
            'lines' => self::linesOf($difference),
        ]);
    }

    /**
     * What differs in a changed action; everything it says and takes for any other, and nothing for a removed one.
     *
     * @param  ActionDifference  $difference
     * @return list<ChangedLineData>
     */
    private static function linesOf(ActionDifference $difference): array
    {
        $action = $difference->action;

        if ($difference->change->is(ActionChange::Removed)) {
            return [];
        }

        if ($difference->change->is(ActionChange::Changed)) {
            return self::changedLinesOf($difference->previous->get(), $action);
        }

        return [
            ...ChangedLineData::ofTexts($action->description, $action->description),
            ...ChangedLineData::ofFields(array_values(ActionFieldLineData::collect($action->fields)), LineChange::Kept),
        ];
    }

    /**
     * What the action was called, sent, said and took, and what of that it does now.
     *
     * @param  IntegrationActionData  $before
     * @param  IntegrationActionData  $after
     * @return list<ChangedLineData>
     */
    private static function changedLinesOf(IntegrationActionData $before, IntegrationActionData $after): array
    {
        $lines = [
            ...ChangedLineData::ofTexts(new Some($before->label), new Some($after->label)),
            ...ChangedLineData::ofTexts(new Some($before->request()), new Some($after->request())),
            ...ChangedLineData::ofTexts($before->description, $after->description),
            ...ChangedLineData::ofChangedFields($before->fields, $after->fields),
        ];

        return array_values(array_filter(
            $lines,
            static fn (ChangedLineData $line): bool => $line->change !== LineChange::Kept,
        ));
    }
}
