<?php

declare(strict_types=1);

namespace Tests\Everything\Database;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Domains\RootModel;
use App\Http\Controllers\RenderPageController;
use App\Models\User;
use Domain\Core\Agents\Models\Agent;
use Domain\Instructions\Shipping\ShippedInstructionWriter;
use Domain\Profiles\Shipping\ShippedProfileWriter;
use Domain\Skills\Shipping\ShippedSkillWriter;
use Generator;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Tests\Drivers\SeenFileSource;
use Tests\PageSwitches\MakesPageEvents;
use Tests\PageSwitches\MakesPageRecords;
use Tests\PageSwitches\PageEvent;
use Tests\Support\QueryPlans\GrowingTables;

/**
 * Makes one record of each type the way a user or an agent does, all of them around one chat, one task and one project.
 */
trait MakesWholeJournal
{
    use MakesOutsideCallers;
    use MakesPageEvents;
    use MakesPageRecords;
    use MakesRarerRecords;
    use MakesRecordsInRareStates;
    use MakesRecordsOfCaller;

    /**
     * How many copies of a record are made: more than one query may give back, with room for what is taken away.
     */
    private const int COPIES = 700;

    /**
     * How many copies come together in one record, for the tables in which that is another number.
     */
    private const array TOGETHER = [
        'actors' => 0,
        'inbox_members' => 58,
        'messages' => 3000,
        'projects' => 0,
        // A waiting request already holds every repository for its account, chat and audience.
        'repository_requests' => 0,
    ];

    /**
     * What the owner of the journal who opens every page is noted under, beside the records of the addresses.
     */
    protected const string VIEWER = 'viewer';

    /**
     * The addresses of the records around which everything happens. The last is the one that is tagged and commented
     * on.
     */
    private const array CENTRAL = [
        'chats/{inbox}',
        'documents/{document}',
        'memories/{memory}',
        'notes/{note}',
        'plans/{plan}',
        'projects/{project}',
        'questions/{question}',
        'tasks/{task}',
    ];

    /**
     * The id of the record made for each address with an open part, by that address.
     *
     * @var array<string, string>
     */
    protected array $recordIds = [];

    /**
     * Fills the tables that grow: a record of each type through the commands, copies of those, and then the shapes in
     * which a journal gets slow.
     */
    private function fillJournal(): void
    {
        $this->makeWholeJournal();

        $host = $this->agentIn($this->recordIds['chats/{inbox}'])->actorId();
        $hostId = Agent::query()->forActorIds([$host])->sole()->id;
        $connection = DB::connection();

        // The limit on what one query gives back leaves this work alone, as it does a migration.
        event(new MigrationsStarted('up'));

        new RecordCopier(
            $connection,
            [...GrowingTables::names(), 'projects'],
            [...array_values($this->centralIds()), $host, $hostId, $this->viewer()->actorId()],
            User::query()->pluck('id')->values()->all(),
        )->copy(self::COPIES, self::TOGETHER);

        $shapes = new JournalShapes($connection);

        $shapes->form($hostId, $this->recordIds['tasks/{task}']);
        $shapes->giveRecordsTo($host, self::ownedTables(), $this->notedIds());
        $shapes->decideProposalsOf($host);

        $artifactId = $this->recordIds['artifacts/{artifact}'];

        $this->noteInput('RestoreArtifactVersionCommand', [
            'target' => $artifactId,
            'version' => 1,
            'basedOn' => $shapes->catchUpArtifacts($artifactId),
        ]);

        $systemId = json_decode($this->recordIds['input:ApproveDesignSystemRulesCommand'], true)['target'];

        $this->noteInput('UseDesignSystemVersionCommand', [
            'target' => $systemId,
            'version' => $shapes->catchUpArtifacts($systemId),
        ]);

        $this->noteScript(json_decode($this->recordIds['input:ApproveScriptCommand'], true)['target']);
        $this->notePublicShares();

        $github = $this->waitingAccount($this->viewer());
        $this->recordIds['github/{code}'] = $this->codeOf($github->id);

        $this->prepareServiceChange();
        $this->notePlayTickets();

        event(new MigrationsEnded('up'));

        // Without them the first save of a setting that renews them would write them all.
        $this->app->make(ShippedSkillWriter::class)->write();
        $this->app->make(ShippedInstructionWriter::class)->write();
        $this->app->make(ShippedProfileWriter::class)->write();
    }

    /**
     * The ids that stand in what was noted: those of the addresses and those in the right inputs.
     *
     * @return list<string>
     */
    private function notedIds(): array
    {
        preg_match_all('/[0-9a-hjkmnp-tv-z]{26}/', implode(' ', $this->recordIds), $ids);

        return array_values(array_unique($ids[0]));
    }

    /**
     * The tables of the records that somebody made: every type but those who make them.
     *
     * @return list<string>
     */
    private static function ownedTables(): array
    {
        $types = array_diff_key(Relation::morphMap(), array_flip(['agent', 'user']));
        $records = array_filter($types, static fn (string $class): bool => is_subclass_of($class, RootModel::class));

        return array_values(array_map(static fn (string $class): string => new $class()->getTable(), $records));
    }

    /**
     * Makes every record, with what happens to each of them.
     */
    private function makeWholeJournal(): void
    {
        $this->app->instance(LockedFileSource::class, new SeenFileSource());

        $this->openJournal('');

        $this->recordIds[self::VIEWER] = $this->viewer()->actorId();

        foreach ($this->pageAddresses() as $address) {
            if (self::opens($address)) {
                $this->addressWith($address, $this->recordIds);
            }
        }

        $event = new PageEvent('', 'chats/{inbox}', $this->centralIds());

        foreach ($this->rarerRecords() as $make) {
            $make();
        }

        foreach ($this->happenings($event) as $steps) {
            iterator_to_array($steps, false);
        }

        foreach ($this->rareStates() as $make) {
            $make();
        }

        $this->asActor($this->chatAgent(), $this->makeRecordsOfCaller(...));

        $this->makeOutsideCallers();
    }

    /**
     * Makes what the agent of the central chat has of its own, while it works in that chat.
     */
    private function makeRecordsOfCaller(): void
    {
        $this->workInRun($this->current()->actor(), $this->recordIds['chats/{inbox}']);

        foreach ($this->recordsOfCaller() as $make) {
            $make();
        }
    }

    /**
     * The id of each central record, by its address.
     *
     * @return array<string, string>
     */
    private function centralIds(): array
    {
        $ids = array_map(fn (string $address): string => $this->recordIds[$address], self::CENTRAL);

        return array_combine(self::CENTRAL, $ids);
    }

    /**
     * The address of every page, as the routes of the application that runs name them.
     *
     * @return list<string>
     */
    private function pageAddresses(): array
    {
        $routes = $this->app->make(Router::class)->getRoutes()->getRoutes();

        $pages = array_filter(
            $routes,
            static fn (Route $route): bool => isset($route->defaults[RenderPageController::PAGE]),
        );

        $addresses = array_map(static fn (Route $route): string => $route->uri(), $pages);

        sort($addresses);

        return $addresses;
    }

    /**
     * The events of the journal, one after another. What takes a record away is left out.
     *
     * @param  PageEvent  $event
     * @return iterable<Generator<int, string>>
     */
    private function happenings(PageEvent $event): iterable
    {
        yield $this->messageEvents($event);
        yield $this->messageContentEvents($event);
        yield $this->reactionEvents($event);
        yield $this->uploadEvents($event);
        yield $this->inboxEvents($event);
        yield $this->chatMarkEvents($event);
        yield $this->chatPinEvents($event);
        yield $this->chatPreferenceEvents($event);
        yield $this->dockItemEvents($event);
        yield $this->chatStepEvents($event);
        yield $this->runEvents($event);
        yield $this->agentStartEvents($event);
        yield $this->agentWaitEvents($event);
        yield $this->fileChangeEvents($event);
        yield $this->presenceEvents($event);
        yield $this->agentEvents($event);
        yield $this->accountEvents($event);
        yield $this->commentEvents($event);
        yield $this->documentEvents($event);
        yield $this->reportEvents($event);
        yield $this->linkEvents($event);
        yield $this->memoryEvents($event);
        yield $this->noteEvents($event);
        yield $this->planEvents($event);
        yield $this->questionEvents($event);
        yield $this->recordShareEvents($event);
        yield $this->repositoryRequestEvents($event);
        yield $this->storageLockEvents($event);
        yield $this->tagEvents($event);
        yield $this->taskEvents($event);
        yield $this->projectEvents($event);
        yield $this->notificationEvents($event);
        yield $this->dialogDraftEvents();
        yield $this->healthEvents();
        yield $this->machineEvents();
        yield $this->settingEvents();
    }
}
