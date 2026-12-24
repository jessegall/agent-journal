<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An action of a proposed integration in the review: where its request goes, what it does and what it takes.
 */
#[TypeScript]
final class ProposedActionData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  string  $request  its method and path
     * @param  Option<string>  $description
     * @param  list<ActionFieldLineData>  $fields
     * @param  Option<string>  $reason  why it cannot be used with the chosen sign-in
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $request,
        public readonly Option $description,
        #[DataCollectionOf(ActionFieldLineData::class)]
        public readonly array $fields,
        public readonly Option $reason,
    ) {}

    /**
     * The action as it was read, for who signs in the way.
     *
     * @param  ReadActionData  $action
     * @param  Option<SignInChoiceData>  $choice
     * @return self
     */
    public static function of(ReadActionData $action, Option $choice): self
    {
        $fields = $action->action->map(static fn (IntegrationActionData $read): array => $read->fields)->getOrElse([]);

        return new self(
            $action->key,
            $action->label,
            $action->detail,
            $action->action->flatMap(static fn (IntegrationActionData $read): Option => $read->description),
            array_map(ActionFieldLineData::fromActionField(...), $fields),
            $action->reasonWith($choice),
        );
    }
}
