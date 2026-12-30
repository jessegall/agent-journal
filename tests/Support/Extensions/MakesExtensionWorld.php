<?php

declare(strict_types=1);

namespace Tests\Support\Extensions;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionProperty;
use Tests\Everything\Calls\Caller;
use Tests\Everything\Calls\CommandList;
use Tests\Everything\Database\RecordCopier;
use Tests\Everything\Inputs\CallInput;
use Tests\Everything\Inputs\CommandInputs;
use Tests\Everything\Inputs\RecordFinder;
use Tests\Everything\Inputs\RuleInputs;
use Tests\Everything\Inputs\RuleValueMaker;
use Tests\PageSwitches\MakesPageRecords;
use Tests\PageSwitches\PageTestCase;
use UnhandledMatchError;

/**
 * The journal the walk over an extension works in: an empty one, or one with the records its own commands and its
 * seeding classes make, and copies of those.
 *
 * @phpstan-require-extends PageTestCase
 */
trait MakesExtensionWorld
{
    use MakesPageRecords {
        MakesPageRecords::openJournal as openOwnedJournal;
        MakesPageRecords::recordAt as recordOfJournal;
    }

    /**
     * What the owner who opens the pages is noted under.
     */
    protected const string VIEWER = 'viewer';

    /**
     * What a user who is not the owner is noted under.
     */
    protected const string SECOND = 'second viewer';

    /**
     * The token of the run in which the agent calls the tools.
     */
    private const string AGENT_TOKEN = 'token-of-the-agent-that-calls';

    /**
     * How many copies of each record of the extension a full journal holds: more than one query may give back.
     */
    private const int COPIES = 600;

    /**
     * How often each command runs when the journal is filled.
     */
    private const int RUNS_EACH = 1;

    /**
     * How many turns a command gets to run when the journal is filled; each takes other records.
     */
    private const int TURNS_TO_TRY = 3;

    /**
     * The records of the journal an extension builds on; those of a domain that is off are left out.
     */
    private const array BUILT_ON = [
        'tasks/{task}',
        'documents/{document}',
        'plans/{plan}',
        'projects/{project}',
        'profiles/{profile}',
        'questions/{question}',
        'notes/{note}',
        'memories/{memory}',
    ];

    /**
     * The ids of the records, by the address each was made for.
     *
     * @var array<string, string>
     */
    protected array $recordIds = [];

    /**
     * Makes the journal, with the records of the extension in a full one.
     */
    protected function makeWorld(bool $isFull): void
    {
        $this->openOwnedJournal('');

        $this->recordIds[self::VIEWER] = $this->viewer()->actorId();
        $this->recordIds[self::SECOND] = $this->newActor()->actorId();

        $this->addressWith('chats/{inbox}', $this->recordIds);

        $this->startCaller();

        if ($isFull) {
            $this->fillWorld();
        }
    }

    /**
     * Has the agent of the chat call tools with its token.
     */
    private function startCaller(): void
    {
        $recordId = $this->recordIds['chats/{inbox}'];

        $this->dispatch(new CreateDriverRunCommand(
            $this->agentIn($recordId)->actorId(),
            $recordId,
            DriverRun::hashOf(self::AGENT_TOKEN),
            driver: new ClaudeAccountProvider()->agentDriver(),
            workingFolder: None::create(),
        ));
    }

    /**
     * @return void
     */
    private function fillWorld(): void
    {
        $listed = $this->app->make(Journal::class);

        foreach (self::BUILT_ON as $address) {
            $name = trim(strstr($address, '{'), '{}');

            if ($this->app->make(RecordTypeRegistry::class)->findClassOf($name)->isDefined()) {
                $this->addressWith($address, $this->recordIds);
            }
        }

        $this->runSeeders();
        $this->runCommands();

        $this->copyRecords();
    }

    /**
     * Runs the classes of the package that make its records.
     */
    private function runSeeders(): void
    {
        foreach (self::seeders() as $seeder) {
            $this->recordIds = [...$this->recordIds, ...$this->app->make($seeder)->seed($this->app)];
        }
    }

    /**
     * Runs each command of the extension a few times with valid input made from its rules.
     */
    private function runCommands(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        foreach ($this->commandsToRun() as $command) {
            $ran = 0;

            for ($turn = 0; $turn < self::TURNS_TO_TRY && $ran < self::RUNS_EACH; $turn++) {
                $ran += $this->runCommand($command, $turn) ? 1 : 0;
            }
        }
    }

    /**
     * The commands of the extension.
     *
     * @return list<class-string>
     */
    private function commandsToRun(): array
    {
        return CommandList::of($this->app);
    }

    /**
     * Runs the command with the first valid input of the turn, and says whether it was let through. What it refused is
     * taken back.
     *
     * @param  class-string  $command
     * @param  int  $turn
     * @param  string  $ending
     * @return bool
     */
    private function runCommand(string $command, int $turn, string $ending = ''): bool
    {
        $types = $this->app->make(RecordTypeRegistry::class);
        $records = new RecordFinder(DB::connection(), $types, $this->recordIds, $turn);
        $commands = new CommandInputs(new RuleInputs(new RuleValueMaker($records)), $records);
        $target = $commands->targetOf($command)->map(static fn (string $id): string => "/{$id}")->getOrElse('');
        $input = array_find($commands->of($command), static fn (CallInput $input): bool => $input->isValid);

        if ($input === null) {
            return false;
        }

        DB::statement('SAVEPOINT seeded');

        $this->withExceptionHandling();

        $values = $input->values;

        // A text that ends as a question does more in some domains, such as one in which a question waits.
        array_walk_recursive($values, static function (mixed &$value) use ($ending): void {
            if (is_string($value) && ! Str::isUlid($value)) {
                $value .= $ending;
            }
        });

        $response = $this->post('/actions/'.class_basename($command).$target, $values);
        $hasRun = $response->status() < 400 && ! session()->has('errors');

        DB::statement($hasRun ? 'RELEASE SAVEPOINT seeded' : 'ROLLBACK TO SAVEPOINT seeded');

        $this->flushSession();

        $this->withoutExceptionHandling();

        return $hasRun;
    }

    /**
     * Copies the records of the models of the extension, so that a list without a limit fails.
     */
    private function copyRecords(): void
    {
        $names = [];

        foreach (Relation::morphMap() as $class) {
            if (WalkedExtension::includes($class) && is_a($class, RootModel::class, true)) {
                $table = new $class()->getTable();

                if (DB::table($table)->exists()) {
                    $names[] = $table;
                } else {
                    Unreached::note(
                        class_basename($class),
                        'no record was made: give a class that implements SeedsExtensionRecords',
                    );
                }
            }
        }

        if ($names === []) {
            return;
        }

        // The limit on what one query gives back leaves this work alone, as it does a migration.
        event(new MigrationsStarted('up'));

        new RecordCopier(
            DB::connection(),
            $names,
            array_values($this->recordIds),
            User::query()->pluck('id')->values()->all(),
        )->copy(self::COPIES);

        event(new MigrationsEnded('up'));
    }

    /**
     * The classes in the test folders of the package that make its records.
     *
     * @return list<class-string<SeedsExtensionRecords>>
     */
    private static function seeders(): array
    {
        $files = new Filesystem();
        $found = [];

        foreach (WalkedExtension::package() as $package) {
            foreach ($package->testFolders() as $namespace => $folder) {
                foreach ($files->isDirectory($folder) ? $files->allFiles($folder) : [] as $file) {
                    $class = $namespace.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

                    if ($file->getExtension() === 'php' && class_exists($class)
                        && is_a($class, SeedsExtensionRecords::class, true)
                        && ! new ReflectionClass($class)->isAbstract()) {
                        $found[] = $class;
                    }
                }
            }
        }

        return $found;
    }

    /**
     * Sends what stands in the header of the caller from now on, or signs the user out for a visitor.
     */
    protected function callAs(Caller $caller): void
    {
        if ($caller !== Caller::User) {
            $this->signOut();
        }

        if ($caller === Caller::Run || $caller === Caller::Agent) {
            $this->withToken(self::AGENT_TOKEN);
        }
    }

    /**
     * The files of an upload are made with it, so none has to be put back.
     */
    protected function keepFiles(): void {}

    /**
     * Has the jobs a call leaves to a worker done within it, as the runs of the journal's own walk do.
     */
    protected function runJobs(): void
    {
        Queue::swap(Queue::getFacadeRoot()->queue);

        Queue::fake(ExtensionJobs::OUTSIDE);
    }

    /**
     * Whether a class of the extension declares the value of the page: what the page has from the journal is judged by
     * the journal's own tests.
     */
    protected function declaresValue(string $address, string $name): bool
    {
        $page = self::pagesByAddress()[$address];
        $property = Str::before($name, '.');

        if (! property_exists($page, $property)) {
            return false;
        }

        $declaring = new ReflectionProperty($page, $property)->getDeclaringClass()->getName();

        $trait = array_find(
            class_uses_recursive($declaring),
            static fn (string $used): bool => property_exists($used, $property),
        );

        return WalkedExtension::includes($trait ?? $declaring);
    }

    /**
     * A component the journal does not hold stands in the package.
     */
    protected function isComponentElsewhere(string $file): bool
    {
        $path = Str::after($file, 'domain/');
        $owner = Str::before($path, '/');
        $rest = Str::after($path, '/');

        foreach (WalkedExtension::package() as $package) {
            return is_file("{$package->path}/{$rest}") || is_file("{$package->path}/domain/{$owner}/{$rest}");
        }

        return false;
    }

    /**
     * {@inheritDoc}
     */
    protected static function opens(string $address): bool
    {
        return true;
    }

    /**
     * Opens the pages in a full journal.
     */
    protected function openJournal(string $address): void
    {
        $this->makeWorld(true);
    }

    /**
     * A record for the last part of the address: one the journal or the extension holds, else one made for it.
     *
     * @param  string  $address
     * @param  array<string, string>  $records
     * @return string
     */
    protected function recordAt(string $address, array $records): string
    {
        if ($this->recordIds === [] || $address === 'chats/{inbox}') {
            return $this->recordOfJournal($address, $records);
        }

        $finder = new RecordFinder(DB::connection(), $this->app->make(RecordTypeRegistry::class), $this->recordIds);

        foreach ($finder->valueAt($address, $address) as $value) {
            return $value;
        }

        try {
            return $this->recordOfJournal($address, $records);
        } catch (UnhandledMatchError) {
            Unreached::note($address, 'there is no value for it: give one in a SeedsExtensionRecords class');

            $this->markTestSkipped("There is no value for {$address}.");
        }
    }
}
