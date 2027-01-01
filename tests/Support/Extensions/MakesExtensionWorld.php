<?php

declare(strict_types=1);

namespace Tests\Support\Extensions;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Options\None;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Reflection\Reflector;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Lines\HookProgram;
use App\Models\User;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Factory;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Override;
use ReflectionClass;
use ReflectionProperty;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;
use Tests\Everything\Calls\Caller;
use Tests\Everything\Calls\CommandList;
use Tests\Everything\Database\FullDatabase;
use Tests\Everything\Database\RecordCopier;
use Tests\Everything\Inputs\CallInput;
use Tests\Everything\Inputs\CommandInputs;
use Tests\Everything\Inputs\RecordFinder;
use Tests\Everything\Inputs\RuleInputs;
use Tests\Everything\Inputs\RuleValueMaker;
use Tests\Everything\Inputs\ToolInputs;
use Tests\Extension\ExtensionJobs;
use Tests\PageSwitches\MakesPageRecords;
use Tests\PageSwitches\PageTestCase;
use Tests\Support\FakeSecretStorage;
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
     * What stands among the noted records that is no record: the count of names used, the secrets and the files.
     */
    private const string MADE = '@made';

    /**
     * The agent that calls tools, among the records.
     */
    protected const string CALLER = 'caller';

    private const string SECRETS = '@secrets';

    private const string FILES = '@files';

    /**
     * The disks whose files belong to the journal that is made.
     */
    private const array DISKS = ['uploads', 'artifacts'];

    /**
     * The ids of the records, by the address each was made for.
     *
     * @var array<string, string>
     */
    protected array $recordIds = [];

    /**
     * Makes the journal, with the records of the extension in a full one, once for a walk: every test after that enters
     * it, and takes back what it changed.
     */
    protected function makeWorld(bool $isFull): void
    {
        $this->standInForWhatIsOutside();

        $database = $this->worldDatabase($isFull);

        if ($database->isFilled()) {
            $this->enterWorld($database->recordIds());

            return;
        }

        Storage::fake('artifacts');

        $this->isArtifactDiskFaked = true;

        $this->openOwnedJournal('');

        $this->recordIds[self::VIEWER] = $this->viewer()->actorId();
        $this->recordIds[self::SECOND] = $this->newActor()->actorId();

        $this->addressWith('chats/{inbox}', $this->recordIds);

        $this->startCaller();

        if ($isFull) {
            $this->fillWorld();
        }

        $this->keepWorld($database);
    }

    /**
     * {@inheritDoc}
     *
     * The journal of a walk stands in a database of its own, which is migrated when it is made.
     */
    #[Override]
    protected function refreshTestDatabase(): void
    {
        $this->worldDatabase($this->isFullWorld())->open();

        $this->beginDatabaseTransaction();
    }

    /**
     * Whether the walk works in a journal with the records of the extension.
     */
    private function isFullWorld(): bool
    {
        return ! defined(static::class.'::IS_FULL') || constant(static::class.'::IS_FULL');
    }

    /**
     * The database of the full or the empty journal of this walk.
     */
    private function worldDatabase(bool $isFull): FullDatabase
    {
        $walk = (string) getenv(WalkRun::NAME);
        $madeFrom = $walk === '' ? (string) getmypid() : $walk;

        return new FullDatabase($this->app, $isFull ? '_walk' : '_walk_empty', $madeFrom);
    }

    /**
     * Ends the transaction around the test for good, with what was made and noted, and starts another in its place.
     *
     * @param  FullDatabase  $database
     * @return void
     */
    private function keepWorld(FullDatabase $database): void
    {
        $files = [];

        foreach (self::DISKS as $name) {
            foreach (Storage::disk($name)->allFiles() as $path) {
                $files[$name][$path] = base64_encode((string) Storage::disk($name)->get($path));
            }
        }

        $database->markFilled([
            ...$this->recordIds,
            self::MADE => (string) $this->made,
            self::SECRETS => json_encode($this->app->make(SecretStorage::class)->kept(), JSON_THROW_ON_ERROR),
            self::FILES => json_encode($files, JSON_THROW_ON_ERROR),
        ]);

        $pdo = DB::connection()->getPdo();

        $pdo->commit();
        $pdo->beginTransaction();

        $this->noteWorld();
    }

    /**
     * Notes that a journal was made, in the file of the walk.
     */
    private function noteWorld(): void
    {
        $file = (string) getenv(WalkRun::WORLDS_FILE);

        if ($file !== '') {
            file_put_contents($file, static::class."\n", FILE_APPEND | LOCK_EX);
        }
    }

    /**
     * Signs in the owner a kept journal was made for, with what stands outside the database as it was made.
     *
     * @param  array<string, string>  $kept
     * @return void
     */
    private function enterWorld(array $kept): void
    {
        config([
            'app.env' => 'local',
            'projects.host_folder' => '/Users/someone/projects',
        ]);

        $this->app->bind(DockerService::class, SeenDocker::class);

        $secrets = json_decode($kept[self::SECRETS], true, flags: JSON_THROW_ON_ERROR);

        $this->app->instance(SecretStorage::class, new FakeSecretStorage($secrets));

        foreach (json_decode($kept[self::FILES], true, flags: JSON_THROW_ON_ERROR) as $name => $files) {
            $disk = Storage::fake($name);

            foreach ($files as $path => $content) {
                $disk->put($path, base64_decode($content));
            }
        }

        $this->isArtifactDiskFaked = true;
        $this->made = (int) $kept[self::MADE];
        $this->recordIds = array_diff_key($kept, array_flip([self::MADE, self::SECRETS, self::FILES]));

        $user = User::query()->findOrFail($this->recordIds[self::VIEWER]);

        $this->actingAs($user);
        $this->current()->actAs($user);
    }

    /**
     * Plays what a walk cannot reach: the program that reads shell commands, and the downloads of agent images.
     */
    private function standInForWhatIsOutside(): void
    {
        $this->app->when(HookProgram::class)->needs(Factory::class)->give(StandInHookProgram::client(...));
        $this->app->instance(LockedFileSource::class, new SeenFileSource());
    }

    /**
     * Has the agent of the chat call tools with its token.
     */
    private function startCaller(): void
    {
        $recordId = $this->recordIds['chats/{inbox}'];

        $agent = $this->agentIn($recordId);
        $filters = AgentFilters::forActors($agent->actorId());

        // The address of an agent's page names the agent, not its actor.
        $this->recordIds[self::CALLER] = $this->app->make(AgentsApi::class)->findFirst($filters)->get()->id;

        $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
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
     * Whether the command deletes a record, which the filling leaves out so the records it made stay.
     *
     * @param  class-string  $command
     * @return bool
     */
    private function deletes(string $command): bool
    {
        foreach (Reflector::of($command)->attributes(Policy::class) as $policy) {
            if ($policy->ability->is(Authorize::Delete)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Runs each command of the extension a few times with valid input made from its rules.
     */
    private function runCommands(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        foreach ($this->commandsToRun() as $command) {
            if ($this->deletes($command)) {
                continue;
            }

            $ran = 0;

            for ($turn = 0; $turn < self::TURNS_TO_TRY && $ran < self::RUNS_EACH; $turn++) {
                $ran += $this->runCommand($command, $turn, keepsRecords: true) ? 1 : 0;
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
     * taken back, and so is what used up records when those are to be kept.
     *
     * @param  class-string  $command
     * @param  int  $turn
     * @param  string  $ending
     * @param  bool  $keepsRecords
     * @return bool
     */
    private function runCommand(string $command, int $turn, string $ending = '', bool $keepsRecords = false): bool
    {
        $types = $this->app->make(RecordTypeRegistry::class);
        $records = new RecordFinder(DB::connection(), $types, $this->recordIds, $turn);
        $commands = new CommandInputs(new RuleInputs(new RuleValueMaker($records)), $records);
        $target = $commands->targetOf($command)->map(static fn (string $id): string => "/{$id}")->getOrElse('');
        $input = array_find($commands->of($command), static fn (CallInput $input): bool => $input->isValid);

        if ($input === null) {
            return false;
        }

        $before = $this->changedRows();

        DB::statement('SAVEPOINT seeded');

        $this->withExceptionHandling();

        $response = $this->post('/actions/'.class_basename($command).$target, self::endingAs($input->values, $ending));
        $hasRun = $response->status() < 400 && ! session()->has('errors');

        $isKept = $hasRun && ! ($keepsRecords && $this->hasUsedUp($before, $target !== ''));

        DB::statement($isKept ? 'RELEASE SAVEPOINT seeded' : 'ROLLBACK TO SAVEPOINT seeded');

        $this->flushSession();

        $this->withoutExceptionHandling();

        return $hasRun;
    }

    /**
     * Calls the tool with its token as the agent of the chat, with its first valid input, and says whether it was let
     * through.
     *
     * @param  string  $name
     * @param  string  $ending
     * @return bool
     */
    private function callToolAsAgent(string $name, string $ending): bool
    {
        $records = new RecordFinder(DB::connection(), $this->app->make(RecordTypeRegistry::class), $this->recordIds);
        $inputs = new ToolInputs(new RuleInputs(new RuleValueMaker($records)), $records);
        $tool = $this->app->make($this->app->make(ToolIndex::class)->classNamed($name)->get());
        $input = array_find($inputs->of($tool, []), static fn (CallInput $input): bool => $input->isValid);

        if ($input === null) {
            return false;
        }

        $call = [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => [
                'name' => $name,
                'arguments' => (object) self::endingAs($input->values, $ending),
            ],
        ];

        // The guard can have forgotten its user by now, so the owner is found again by the id that was noted.
        $viewer = $this->current()->actor();
        $user = User::query()->findOrFail($this->recordIds[self::VIEWER]);

        $this->withoutMiddleware(ThrottleRequests::class);

        $this->callAs(Caller::Agent);

        $this->withExceptionHandling();

        $response = $this->postJson('/agent/mcp/v1', $call);

        $this->withoutExceptionHandling();

        $this->flushHeaders();

        $this->actingAs($user);
        $this->current()->actAs($viewer);

        return $response->status() < 400 && $response->json('result.isError') === false;
    }

    /**
     * The values with the ending after each text that is no id: a text that ends as a question does more in some
     * domains, such as one in which a question waits.
     *
     * @param  array<string, mixed>  $values
     * @param  string  $ending
     * @return array<string, mixed>
     */
    private static function endingAs(array $values, string $ending): array
    {
        array_walk_recursive($values, static function (mixed &$value) use ($ending): void {
            if (is_string($value) && ! Str::isUlid($value)) {
                $value .= $ending;
            }
        });

        return $values;
    }

    /**
     * Whether a record was deleted since, or one that was there changed by a command aimed at a record: the next
     * command and the pages need them as they were made.
     *
     * @param  array{deleted: int, updated: int}  $before
     * @param  bool  $isAimed
     * @return bool
     */
    private function hasUsedUp(array $before, bool $isAimed): bool
    {
        $after = $this->changedRows();

        return $after['deleted'] > $before['deleted'] || ($isAimed && $after['updated'] > $before['updated']);
    }

    /**
     * How many rows of the tables of records this transaction deleted and updated, those taken back included.
     *
     * @return array{deleted: int, updated: int}
     */
    private function changedRows(): array
    {
        $tables = [];

        foreach (Relation::morphMap() as $class) {
            if (is_a($class, RootModel::class, true)) {
                $tables[] = new $class()->getTable();
            }
        }

        $counted = DB::table('pg_stat_xact_user_tables')
            ->whereIn('relname', $tables)
            ->selectRaw('coalesce(sum(n_tup_del), 0) as deleted, coalesce(sum(n_tup_upd), 0) as updated')
            ->first();

        return [
            'deleted' => (int) $counted->deleted,
            'updated' => (int) $counted->updated,
        ];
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
        // The owner of a component is a domain, or a maker, a name and a domain.
        $owner = Str::between($file, 'domain/', '/resources/js/');
        $domain = Str::afterLast($owner, '/');
        $rest = 'resources/js/'.Str::after($file, '/resources/js/');

        foreach (WalkedExtension::package() as $package) {
            return is_file("{$package->path}/{$rest}") || is_file("{$package->path}/domain/{$domain}/{$rest}");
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

        // A page about an agent opens on the one that calls tools, so what it does shows there.
        if (str_ends_with($address, '/{agent}')) {
            return $this->recordIds[self::CALLER];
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
