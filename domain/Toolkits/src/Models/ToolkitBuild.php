<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Toolkits\Catalog\ToolkitDigest;
use Domain\Toolkits\Data\AttemptOutcomeData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\RecordAttemptStepData;
use Domain\Toolkits\Data\RetryToolkitBuildData;
use Domain\Toolkits\Data\ToolDefinitionData;
use Domain\Toolkits\Dto\AttemptObservation;
use Domain\Toolkits\Dto\AvailableProgram;
use Domain\Toolkits\Dto\BoundedProgramOutput;
use Domain\Toolkits\Dto\BuildRequest;
use Domain\Toolkits\Dto\BuildWork;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Events\ToolkitBuildChanged;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\Concerns\Api\ToolkitBuildRelationApi;
use Domain\Toolkits\Resources\ToolkitBuildResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * The build of one saved choice of a profile for one target: its status, the attempt in hand and the one whose image
 * starts may use, with every attempt and program check it made.
 *
 * @property string $id
 * @property string $profile_id
 * @property int $choice_version
 * @property string $target_digest
 * @property string $profile_name
 * @property string $selection_digest
 * @property array<string,mixed> $target
 * @property BuildStatus $status
 * @property int $version
 * @property-read ClearableOption<int> $active_attempt
 * @property-write int|Option<int> $active_attempt
 * @property-read ClearableOption<int> $published_attempt
 * @property-write int|Option<int> $published_attempt
 * @property int $recoveries
 * @property-read ClearableOption<string> $queued_at
 * @property-write string|Option<string>|\DateTimeInterface $queued_at
 * @property string $availability
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, ToolkitAttempt> $attempts
 * @property-read int|null $attempts_count
 * @property-read Collection<int, ToolkitProbe> $probes
 * @property-read int|null $probes_count
 * @property-read ToolkitSelection $selection
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forChoice(int $choiceVersion, string $targetDigest)
 * @method static \App\Engine\Domains\ModelQuery<static> forProfile(string $profileId)
 * @method static \App\Engine\Domains\ModelQuery<static> forProfiles(list<string> $profileIds)
 * @method static \App\Engine\Domains\ModelQuery<static> inUse()
 * @method static \App\Engine\Domains\ModelQuery<static> inWork()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newestPerProfile()
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> oldestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> problems()
 * @method static \App\Engine\Domains\ModelQuery<static> publishing(list<string> $digests)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withProof(string $proofDigest)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutWorkerAt(\Carbon\CarbonInterface $time)
 *
 * @mixin \Eloquent
 */
#[Table('toolkit_builds')]
final class ToolkitBuild extends RootModel
{
    use ToolkitBuildRelationApi;

    /**
     * How often a build is queued again by itself after its worker stopped halfway.
     */
    private const int AUTOMATIC_RECOVERY_LIMIT = 1;

    /**
     * The most of its output an attempt keeps.
     */
    private const int OUTPUT_BYTE_LIMIT = 16 * 1024;

    /**
     * How long a build may wait in the queue before its job counts as lost; longer than one build takes.
     */
    private const int QUEUE_MINUTES = 35;

    /**
     * @var array<string, int|string|BuildStatus>
     */
    protected $attributes = [
        'version' => 1,
        'recoveries' => 0,
        'availability' => 'absent',
        'status' => BuildStatus::Queued,
    ];

    /**
     * @column status \Domain\Toolkits\Enums\BuildStatus
     * @column target array<string,mixed>
     * @column active_attempt \App\Engine\Options\ClearableOption<int>
     * @column published_attempt \App\Engine\Options\ClearableOption<int>
     * @column queued_at \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'choice_version' => 'integer',
            'target' => 'array',
            'status' => BuildStatus::class,
            'version' => 'integer',
            'active_attempt' => ClearableOption::class,
            'published_attempt' => ClearableOption::class,
            'recoveries' => 'integer',
            'queued_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A queued build of the request, waiting for a worker.
     */
    public static function create(BuildRequest $request): self
    {
        $build = new self();

        $build->fillFromData($request);

        $build->target = $request->target->toArray();
        $build->queued_at = now();

        $build->save();

        $build->raise(new ToolkitBuildChanged($build->id, $build->version, $build->status));

        return $build;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes in what a worker reports: a claim of the queued build starts its next attempt, and the holder of the active
     * attempt moves it on or ends it; anything from another worker, an older attempt or another release changes nothing.
     */
    public function record(AttemptObservation $observed, string $release): void
    {
        if ($observed->claims()) {
            $this->claimIfQueued($observed, $release);

            return;
        }

        $attempt = $this->firstAttemptsNumbered($observed->number)
            ->filter(fn (ToolkitAttempt $found): bool => $this->isActive($found) && $found->owns($observed, $release));

        foreach ($attempt as $owned) {
            if ($observed->continues()) {
                $this->checkpoint($owned, $observed);

                return;
            }

            $this->finish($owned, $observed);
        }
    }

    // ----------[ Relations ]----------

    /**
     * The attempt of the number, when the build had it.
     *
     * @param  int  $number
     * @return HasMany<ToolkitAttempt, $this>
     */
    public function attemptsNumbered(int $number): HasMany
    {
        return $this->attempts()->where('number', $number);
    }

    /**
     * The checks of the attempt of the number, in the order they ended.
     *
     * @param  int  $attemptNumber
     * @return HasMany<ToolkitProbe, $this>
     */
    public function probesOfAttempt(int $attemptNumber): HasMany
    {
        return $this->probes()->where('attempt_number', $attemptNumber)->orderBy('created_at')->orderBy('id');
    }

    /**
     * The selection of the profile the build is for, also once it is retired.
     *
     * @return BelongsTo<ToolkitSelection, $this>
     */
    public function selection(): BelongsTo
    {
        return $this->belongsTo(ToolkitSelection::class, 'profile_id', 'profile_id');
    }

    /**
     * Every attempt of the build.
     *
     * @return HasMany<ToolkitAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(ToolkitAttempt::class);
    }

    /**
     * Every program check of every attempt of the build.
     *
     * @return HasMany<ToolkitProbe, $this>
     */
    public function probes(): HasMany
    {
        return $this->hasMany(ToolkitProbe::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Queues the build again after it ended, unless it is already queued or running, which the retry then joins; new
     * starts stop using its image until an attempt publishes one again. Gives whether it queued the build.
     *
     * @param  RetryToolkitBuildData  $data
     * @return bool
     *
     * @throws ToolkitRefused
     */
    public function retry(RetryToolkitBuildData $data): bool
    {
        if ($this->isInProgress()) {
            return false;
        }

        $this->assertRetryable($data);

        $this->queueAgain();

        return true;
    }

    /**
     * Queues the build again because Docker lost the image it published; a build that is in work, or publishes another
     * image by now, stays as it is. Gives whether it queued the build.
     */
    public function repair(string $missingDigest): bool
    {
        $isLost = $this->publishedImage()
            ->filter(static fn (ProgramImageData $image): bool => $image->imageDigest === $missingDigest)
            ->isDefined();

        if ($this->isInProgress() || ! $isLost) {
            return false;
        }

        $this->queueAgain();

        return true;
    }

    /**
     * Picks up the build when nobody works on it any more, and gives whether it waits for a worker now. An attempt its
     * worker left halfway is interrupted; the first time the build is queued again by itself, after that only a retry
     * queues it.
     */
    public function resume(): bool
    {
        $abandoned = $this->active_attempt
            ->flatMap($this->firstAttemptsNumbered(?))
            ->filter(static fn (ToolkitAttempt $attempt): bool => $attempt->isAbandoned());

        foreach ($abandoned as $attempt) {
            $attempt->interrupt();

            $this->active_attempt->clear();

            $canTryAgain = $this->recoveries < self::AUTOMATIC_RECOVERY_LIMIT;

            if ($canTryAgain) {
                $this->recoveries++;
                $this->queued_at = now();
            }

            $this->changeStatus($canTryAgain ? BuildStatus::Queued : BuildStatus::Interrupted);
        }

        return $this->status->is(BuildStatus::Queued);
    }

    /**
     * Whether the build ended without the whole image, so a user may want to do something about it.
     */
    public function isIncomplete(): bool
    {
        return $this->status->isOneOf(BuildStatus::Partial, BuildStatus::Failed, BuildStatus::Interrupted);
    }

    /**
     * Whether the build is queued or a worker is on it.
     */
    public function isInProgress(): bool
    {
        return $this->status->isOneOf(BuildStatus::Queued, BuildStatus::Building, BuildStatus::Checking);
    }

    // ----------[ Getters ]----------

    /**
     * The work of the build's active attempt when the claim won it: the steps of its choice that install files in build
     * order, the programs they offer and the commands the agent image already holds; none for a claim that lost.
     *
     * @param  AttemptObservation  $claim
     * @param  CarbonImmutable  $deadline
     * @return Option<BuildWork>
     */
    public function workOwnedBy(AttemptObservation $claim, CarbonImmutable $deadline): Option
    {
        $won = $this->active_attempt
            ->flatMap($this->firstAttemptsNumbered(?))
            ->filter(static fn (ToolkitAttempt $attempt): bool => $attempt->owns($claim, $claim->release));

        return $won->map($this->workOf(?, $claim, $deadline));
    }

    /**
     * The image new starts run on, with the command names whose tools passed every check; none while no attempt is
     * published.
     *
     * @return Option<ProgramImageData>
     */
    public function publishedImage(): Option
    {
        return $this->published_attempt
            ->flatMap($this->firstAttemptsNumbered(?))
            ->map($this->receiptOf(...));
    }

    /**
     * The tools new starts get from the published attempt: those whose every check passed, sorted.
     *
     * @return list<string>
     */
    public function publishedTools(): array
    {
        $probes = $this->publishedProbes();
        $failed = $this->failedTools();

        return $probes->where('essential', false)->pluck('tool')->diff($failed)->unique()->sort()->values()->all();
    }

    /**
     * The attempt started last.
     *
     * @return Option<ToolkitAttempt>
     */
    public function newestAttempt(): Option
    {
        return $this->firstAttemptsNumbered($this->countAttempts());
    }

    /**
     * What went wrong in the newest attempt as a user reads it: each command that did not run as it should with the end
     * of its output, and the end of what the build itself printed.
     */
    public function problemText(): string
    {
        $pieces = [];

        foreach ($this->newestAttempt() as $attempt) {
            foreach ($this->getProbesOfAttempt($attempt->number)->reject->hasPassed() as $probe) {
                $pieces[] = $probe->problemText();
            }

            foreach ($attempt->tail as $tail) {
                $pieces[] = $tail;
            }
        }

        $shownPieces = array_filter($pieces);
        $text = implode("\n\n", $shownPieces);

        return trim($text);
    }

    /**
     * The command names of the tools the published attempt left out.
     *
     * @return list<string>
     */
    public function leftOutCommands(): array
    {
        return $this->publishedProbes()->whereIn('tool', $this->failedTools())->pluck('alias')->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolkitBuildResource
    {
        return ToolkitBuildResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a retry requested at an older version, or of a build whose attempt published an image every check passed.
     *
     * @param  RetryToolkitBuildData  $data
     *
     * @throws ToolkitRefused
     */
    private function assertRetryable(RetryToolkitBuildData $data): void
    {
        if ($data->isStaleAt($this->version)) {
            throw ToolkitRefused::stale();
        }

        if ($this->status->is(BuildStatus::Ready)) {
            throw ToolkitRefused::buildReady();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Puts the build in the queue as if it were new: no attempt works on it, none is published, and it may recover by
     * itself once more.
     */
    private function queueAgain(): void
    {
        $this->recoveries = 0;

        $this->active_attempt->clear();
        $this->published_attempt->clear();

        $this->availability = 'absent';
        $this->queued_at = now();

        $this->changeStatus(BuildStatus::Queued);
    }

    /**
     * The receipt a session keeps of the attempt's image.
     */
    private function receiptOf(ToolkitAttempt $attempt): ProgramImageData
    {
        $tools = $this->publishedTools();
        $names = $this->publishedProbes()->whereIn('tool', $tools)->pluck('alias')->sort()->values()->all();

        return ProgramImageData::from([
            'selectionDigest' => $this->selection_digest,
            'providerDigest' => $this->target['providerDigest'],
            'machine' => $this->target['machine'],
            'platform' => $this->target['platform'],
            'imageDigest' => $attempt->image_digest->get(),
            'proofDigest' => $attempt->proof_digest->get(),
            'programs' => $names,
        ]);
    }

    /**
     * Starts the next attempt when the build is queued at the version the worker was handed.
     */
    private function claimIfQueued(AttemptObservation $claim, string $release): void
    {
        if (! $this->isQueued($claim) || $claim->release !== $release) {
            return;
        }

        $attempt = $this->createAttempt($claim);

        $this->active_attempt = $attempt->number;

        $this->changeStatus(BuildStatus::Building);
    }

    /**
     * Whether it is queued.
     */
    private function isQueued(AttemptObservation $claim): bool
    {
        return $this->status->is(BuildStatus::Queued) && $claim->queuedVersion === $this->version;
    }

    /**
     * Keeps a step the attempt finished or a check it made; the first check moves the build to Checking.
     */
    private function checkpoint(ToolkitAttempt $attempt, AttemptObservation $observed): void
    {
        foreach ($observed->step as $step) {
            $attempt->recordStep(RecordAttemptStepData::from(['step' => $step]));
        }

        foreach ($observed->probe as $probe) {
            $this->createProbe($attempt, $probe);

            if ($this->status->is(BuildStatus::Building)) {
                $this->changeStatus(BuildStatus::Checking);
            }
        }
    }

    /**
     * Ends the attempt with the outcome its checks prove, and publishes its image when starts may use it.
     */
    private function finish(ToolkitAttempt $attempt, AttemptObservation $observed): void
    {
        $outcome = $this->checkedOutcome($attempt, $observed);

        $output = $observed->output->map(self::boundedOutputOf(...));

        $attempt->finish($outcome, $output);

        $this->active_attempt->clear();

        if ($outcome->isUsable()) {
            $this->published_attempt = $attempt->number;
            $this->availability = 'present';
        }

        $this->changeStatus($outcome->status);
    }

    /**
     * The end of what an attempt printed that it keeps.
     */
    private static function boundedOutputOf(string $printed): BoundedProgramOutput
    {
        return BoundedProgramOutput::endOf($printed, self::OUTPUT_BYTE_LIMIT);
    }

    /**
     * The outcome the attempt's checks prove: a failed install or essential check fails it, a check missing or not
     * finished interrupts it, a failed optional check withholds its whole tool and leaves it Partial, and all passing
     * makes it Ready, with the digest of the whole ordered proof.
     */
    private function checkedOutcome(ToolkitAttempt $attempt, AttemptObservation $observed): AttemptOutcomeData
    {
        $probes = $this->getProbesOfAttempt($attempt->number);
        $failed = $probes->filter->hasFailed();
        $unfinished = $probes->reject->hasPassed();
        $isMissing = $observed->imageDigest->isEmpty() || $probes->isEmpty();
        $hasIsEssentialFailure = $failed->contains(static fn (ToolkitProbe $probe): bool => $probe->essential);
        $refused = $failed->pluck('tool')->unique()->sort()->values()->all();

        $status = match (true) {
            $observed->hasFailedInstall, $hasIsEssentialFailure => BuildStatus::Failed,
            $isMissing, $unfinished->count() > $failed->count() => BuildStatus::Interrupted,
            $failed->isNotEmpty() => BuildStatus::Partial,
            default => BuildStatus::Ready,
        };

        return AttemptOutcomeData::from([
            'status' => $status,
            'refusedTools' => $refused,
            'imageDigest' => $observed->imageDigest,
            'proofDigest' => $this->proofDigestOf($status, $attempt, $probes, $observed->imageDigest),
        ]);
    }

    /**
     * The digest of the whole ordered proof, for an outcome whose image starts may use; none without an image.
     *
     * @param  BuildStatus  $status
     * @param  ToolkitAttempt  $attempt
     * @param  Collection<int, ToolkitProbe>  $probes
     * @param  Option<string>  $imageDigest
     * @return Option<string>
     */
    private function proofDigestOf(
        BuildStatus $status,
        ToolkitAttempt $attempt,
        Collection $probes,
        Option $imageDigest = new None(),
    ): Option {
        if ($status->isNotOneOf(BuildStatus::Ready, BuildStatus::Partial)) {
            return None::create();
        }

        $proof = [
            'target' => $this->target_digest,
            'steps' => $attempt->steps,
            'checks' => $probes->map(static fn (ToolkitProbe $probe): array => $probe->asResource()->toArray())->all(),
        ];

        return $imageDigest->map(static fn (string $image): string => ToolkitDigest::of([
            ...$proof,
            'image' => $image,
        ]));
    }

    /**
     * The tools with a command that did not pass its check in the published attempt.
     *
     * @return list<string>
     */
    private function failedTools(): array
    {
        return $this->publishedProbes()->reject->hasPassed()->pluck('tool')->unique()->values()->all();
    }

    /**
     * The checks of the published attempt; none while no attempt is published.
     *
     * @return Collection<int, ToolkitProbe>
     */
    private function publishedProbes(): Collection
    {
        foreach ($this->published_attempt as $number) {
            return $this->getProbesOfAttempt($number);
        }

        return new Collection();
    }

    /**
     * The work of an attempt: what the build's choice installs on its target, under the claim's secret and release.
     */
    private function workOf(ToolkitAttempt $attempt, AttemptObservation $claim, CarbonImmutable $deadline): BuildWork
    {
        $entries = $this->selection->getChoicesNumbered($this->choice_version)->sole()->manifest->entries;

        $steps = array_filter($entries, static fn (FrozenEntryData $entry): bool => $entry->installsFiles());
        $programs = self::programsOf($entries);
        $installed = array_filter($programs, static fn (AvailableProgram $program): bool => $program->isInstalled);

        return BuildWork::from([
            'buildId' => $this->id,
            'number' => $attempt->number,
            'secret' => $claim->secret,
            'release' => $claim->release,
            'provider' => $this->target['provider'],
            'platform' => $this->target['platform'],
            'steps' => array_values($steps),
            'exports' => array_column($installed, 'path', 'name'),
            'programs' => $programs,
            'baseCommands' => self::baseCommandsOf($entries),
            'deadline' => $deadline,
        ]);
    }

    /**
     * Every command name the choice's tools offer, with the file it must lead to.
     *
     * @param  list<FrozenEntryData>  $entries
     * @return list<AvailableProgram>
     */
    private static function programsOf(array $entries): array
    {
        $steps = [];
        $programs = [];

        foreach ($entries as $entry) {
            $steps[$entry->reference->pin()] = $entry;
        }

        foreach ($entries as $entry) {
            $definition = $entry->definition->typed();

            if (! $definition instanceof ToolDefinitionData) {
                continue;
            }

            $step = $steps[$definition->step->pin()];

            foreach ($definition->programs as $name => $program) {
                $path = $step->stepExports()[$program];
                $key = $entry->reference->key;
                $isInstalled = $step->installsFiles();

                $programs[] = AvailableProgram::ofTool($key, $name, $path, $definition->arguments, $isInstalled);
            }
        }

        return $programs;
    }

    /**
     * The commands the agent image already holds, as the choice's steps that install nothing name them.
     *
     * @param  list<FrozenEntryData>  $entries
     * @return list<string>
     */
    private static function baseCommandsOf(array $entries): array
    {
        $commands = [];

        foreach ($entries as $entry) {
            if ($entry->hasType(EntryType::Step) && ! $entry->installsFiles()) {
                $commands = [
                    ...$commands,
                    ...array_keys($entry->stepExports()),
                ];
            }
        }

        return $commands;
    }

    /**
     * Whether the attempt is the one the build has in hand.
     */
    private function isActive(ToolkitAttempt $attempt): bool
    {
        return $this->active_attempt->select($attempt->number)->isDefined();
    }

    /**
     * Moves the build to the status, a version further, and says so.
     */
    private function changeStatus(BuildStatus $status): void
    {
        $this->status = $status;
        $this->version++;

        $this->save();

        $this->raise(new ToolkitBuildChanged($this->id, $this->version, $this->status));
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the builds to those of the profile.
     *
     * @param  Builder<self>  $query
     * @param  string  $profileId
     */
    #[Scope]
    protected function forProfile(Builder $query, string $profileId): void
    {
        $query->where('profile_id', $profileId);
    }

    /**
     * Limits the builds to the one of the choice's version and target.
     *
     * @param  Builder<self>  $query
     * @param  int  $choiceVersion
     * @param  string  $targetDigest
     */
    #[Scope]
    protected function forChoice(Builder $query, int $choiceVersion, string $targetDigest): void
    {
        $query->where('choice_version', $choiceVersion)->where('target_digest', $targetDigest);
    }

    /**
     * Limits the builds to those not ended: queued, building or checking.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notEnded(Builder $query): void
    {
        $query->whereIn('status', [BuildStatus::Queued, BuildStatus::Building, BuildStatus::Checking]);
    }

    /**
     * Limits the builds to those of the choice a profile has now.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inUse(Builder $query): void
    {
        $query->whereHas('selection', static function (Builder $selections): void {
            $selections->active()->whereColumn('applied_version', 'toolkit_builds.choice_version');
        });
    }

    /**
     * Limits the builds to those whose published attempt made any of the images.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $digests
     */
    #[Scope]
    protected function publishing(Builder $query, array $digests): void
    {
        $query->whereHas('attempts', static function (Builder $attempts) use ($digests): void {
            $attempts->whereIn('image_digest', $digests)->whereColumn('number', 'toolkit_builds.published_attempt');
        });
    }

    /**
     * Orders the builds from the newest to the first requested.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Limits the builds to the newest one of each profile among those of the same choice version.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestPerProfile(Builder $query): void
    {
        $newer = $query->getQuery()->newQuery()->from('toolkit_builds as newer')
            ->whereColumn('newer.profile_id', 'toolkit_builds.profile_id')
            ->whereColumn('newer.choice_version', 'toolkit_builds.choice_version')
            ->whereRaw('(newer.created_at, newer.id) > (toolkit_builds.created_at, toolkit_builds.id)');

        $query->whereNotExists($newer);
    }

    /**
     * Limits the builds to those of the profiles.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $profileIds
     */
    #[Scope]
    protected function forProfiles(Builder $query, array $profileIds): void
    {
        $query->whereIn('profile_id', $profileIds);
    }

    /**
     * Orders the builds from the first requested to the newest.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('created_at')->orderBy('id');
    }

    /**
     * Limits the builds to those a worker installs or checks now.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inWork(Builder $query): void
    {
        $query->whereIn('status', [BuildStatus::Building, BuildStatus::Checking]);
    }

    /**
     * Limits the builds to those nobody works on at the time: queued so long that their job is lost, or in work with a
     * worker whose time ran out; the oldest first.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function withoutWorkerAt(Builder $query, CarbonInterface $time): void
    {
        $latestQueueTime = $time->copy()->subMinutes(self::QUEUE_MINUTES);

        $query->whereHas('attempts', static function (Builder $attempts) use ($time): void {
            $attempts->whereNull('ended_at')->where('lease_until', '<=', $time);
        });

        $query->orWhere(static function (Builder $waiting) use ($latestQueueTime): void {
            $waiting->where('status', BuildStatus::Queued)->where('queued_at', '<=', $latestQueueTime);
        });

        $query->orderBy('queued_at')->orderBy('id');
    }

    /**
     * Limits the builds to those that ended failed or interrupted.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function problems(Builder $query): void
    {
        $query->whereIn('status', [BuildStatus::Failed, BuildStatus::Interrupted]);
    }

    /**
     * Limits the builds to the one an attempt of which has the proof.
     *
     * @param  Builder<self>  $query
     * @param  string  $proofDigest
     */
    #[Scope]
    protected function withProof(Builder $query, string $proofDigest): void
    {
        $query->whereHas(
            'attempts',
            static fn (Builder $attempts): Builder => $attempts->where('proof_digest', $proofDigest),
        );
    }
}
