<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Automation\Dto\AutomationExample;

/**
 * Reads an example as the definition of an automation in a chat, and what it lacks there.
 */
final readonly class ExampleDefinitionReader
{
    public function __construct(
        private ExampleDraftFactory $drafts,
        private ServiceUseEditor $services,
        private DraftGapFinder $gaps,
    ) {}

    /**
     * The example with what the place gives it, its times in the time zone.
     */
    public function read(
        AutomationExample $example,
        Actor $actor,
        RecordReference $place,
        string $timezone,
    ): DraftDefinition {
        $known = $this->drafts->fieldsOf($actor, $place, new Some($example->key));
        $fields = $this->services->checkedIn($actor, $place, new ServiceUseBag(), $known);

        return new DraftDefinition(['trigger' => ['timezone' => $timezone]])->with($fields);
    }

    /**
     * What the example lacks in the place, in a few words; none for one that can be made there.
     *
     * @param  AutomationExample  $example
     * @param  Actor  $actor
     * @param  RecordReference  $place
     * @return Option<string>
     */
    public function obstacleOf(AutomationExample $example, Actor $actor, RecordReference $place): Option
    {
        $definition = $this->read($example, $actor, $place, date_default_timezone_get());

        return Option::fromArraysValue($this->gaps->in($definition, $place), 0)
            ->map(static fn (string $field): string => self::wordsFor($field, $example));
    }

    /**
     * What to say of an example whose field is left.
     */
    private static function wordsFor(string $field, AutomationExample $example): string
    {
        if ($field === 'trigger.target') {
            return __('automation.use_example.needs_project');
        }

        return $example->shownService()
            ->filter(static fn (): bool => str_starts_with($field, 'integrations.'))
            ->map(static fn (string $service): string => __('automation.use_example.needs', ['name' => $service]))
            ->getOrElse(__('automation.use_example.needs_details'));
    }
}
