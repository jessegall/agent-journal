<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Domain\Automation\Contracts\AutomationHomePage;
use Domain\Automation\Data\AutomationStartPlaceData;
use Domain\Automation\Exceptions\RegistrationConflict;
use Illuminate\Container\Attributes\Scoped;

/**
 * The page contributions of the domains that host automations.
 */
#[Scoped]
final readonly class AutomationHomePages
{
    public function __construct(private Journal $journal, private RecordTypeRegistry $types) {}

    /**
     * The places the viewer may see, read together for each kind of place.
     *
     * @param  Actor  $viewer
     * @param  list<string>  $places
     * @return array<string, string>
     */
    public function visiblePlaces(Actor $viewer, array $places): array
    {
        $byType = [];

        foreach (array_unique($places) as $place) {
            $reference = RecordReference::fromText($place);

            $byType[$reference->type][] = $reference->id;
        }

        $visible = [];

        foreach ($byType as $type => $ids) {
            foreach ($this->forType($type) as $page) {
                $visible += $page->visiblePlaces($viewer, $ids);
            }
        }

        return $visible;
    }

    /**
     * The places the viewer can start an automation in with an agent.
     *
     * @param  Actor  $viewer
     * @return list<AutomationStartPlaceData>
     */
    public function startPlaces(Actor $viewer): array
    {
        $places = [];

        foreach ($this->classes() as $class) {
            array_push($places, ...$class->make()->startPlaces($viewer));
        }

        return $places;
    }

    /**
     * The page contribution, when the domain of a record type supplies one.
     *
     * @param  string  $type
     * @return Option<AutomationHomePage>
     */
    public function forType(string $type): Option
    {
        return $this->types->findClassOf($type)
            ->flatMap(Option::fromArraysValue($this->classes(), ?))
            ->map(static fn (JournalClass $class): AutomationHomePage => $class->make());
    }

    /**
     * The page contributions, by the class of the record they are for.
     *
     * @return array<string, JournalClass<AutomationHomePage>>
     */
    private function classes(): array
    {
        return $this->journal->extensions()
            ->implementing(AutomationHomePage::class)
            ->keyedBy(ForRecord::class, 'model', RegistrationConflict::twoClasses(...));
    }
}
