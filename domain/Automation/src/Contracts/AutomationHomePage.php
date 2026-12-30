<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Records\RecordReference;
use Domain\Automation\Data\AutomationStartPlaceData;

/**
 * Presents the homes of automations and their reader on the automations page.
 */
interface AutomationHomePage
{
    /**
     * The places the viewer may read, keyed by their record reference.
     *
     * @param  Actor  $viewer
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    public function visiblePlaces(Actor $viewer, array $ids): array;

    /**
     * The labels of the places among the ids that open for the viewer by their link, keyed by their reference.
     *
     * @param  Actor  $viewer
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    public function openedPlaces(Actor $viewer, array $ids): array;

    /**
     * The mark of the agent that works in each of the places, keyed by its reference; a place without one is left out.
     *
     * @param  list<RecordReference>  $places
     * @return array<string, DriverMarkData>
     */
    public function agentMarksOf(array $places): array;

    /**
     * The places the viewer can start an automation in with an agent, the one that was opened last first.
     *
     * @param  Actor  $viewer
     * @return list<AutomationStartPlaceData>
     */
    public function startPlaces(Actor $viewer): array;

    /**
     * The reader for an automation in this kind of place.
     */
    public function readerComponent(): PageComponentData;

    /**
     * The reader's data for an automation the viewer may see: what changes with the automation.
     */
    public function readerData(RecordReference $place, AutomationContract $automation): JournalData;

    /**
     * What stands around the automation in its reader and stays the same as it changes.
     */
    public function homeData(RecordReference $place, AutomationContract $automation): JournalData;
}
