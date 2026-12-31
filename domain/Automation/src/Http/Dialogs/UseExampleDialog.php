<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Dialogs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;
use Domain\Automation\Commands\CreateExampleAutomations\CreateExampleAutomationsCommand;
use Domain\Automation\Data\AutomationStartPlaceData;
use Domain\Automation\Data\UseExampleData;
use Domain\Automation\Http\Requests\UseExampleRequest;
use Domain\Automation\Http\Resolvers\AutomationStartReader;
use Domain\Automation\Support\ExampleDefinitionReader;
use Domain\Automation\Support\ExampleRegistry;
use Override;

/**
 * Shows which automations the examples become in a chat, before any is made.
 */
#[DialogComponent('components/dialog/UseExampleDialog')]
final readonly class UseExampleDialog implements PageDialog
{
    public function __construct(
        private UseExampleRequest $request,
        private CurrentActor $current,
        private AutomationStartReader $starts,
        private ExampleRegistry $examples,
        private ExampleDefinitionReader $definitions,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): UseExampleData
    {
        $start = $this->starts->read();
        $offered = array_map(static fn (AutomationStartPlaceData $one): string => $one->place, $start->places);

        $place = $this->request->chosenPlace()
            ->filter(static fn (string $chosen): bool => in_array($chosen, $offered, true))
            ->orElse(Option::fromArraysValue($offered, 0));

        return UseExampleData::from([
            'examples' => $start->examples,
            'obstacles' => $place->map($this->obstaclesIn(...))->getOrElse([]),
            'places' => $start->places,
            'place' => $place,
            'createHref' => ReaderActionAddress::withoutRecord(CreateExampleAutomationsCommand::class),
        ]);
    }

    /**
     * What each example lacks in the chat, by its key; one that lacks nothing is left out.
     *
     * @param  string  $place
     * @return array<string, string>
     */
    private function obstaclesIn(string $place): array
    {
        $home = RecordReference::fromText($place);
        $actor = $this->current->actor();
        $obstacles = [];

        foreach ($this->examples->all() as $example) {
            foreach ($this->definitions->obstacleOf($example, $actor, $home) as $obstacle) {
                $obstacles[$example->key] = $obstacle;
            }
        }

        return $obstacles;
    }
}
