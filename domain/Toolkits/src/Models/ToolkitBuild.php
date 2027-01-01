<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Authorization\WithoutPolicy;
use App\Engine\Docker\Dto\SealPaths;
use App\Engine\Docker\ImageSealReader;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Toolkits\Catalogue\ToolkitDigest;
use Domain\Toolkits\Data\AttemptOutcomeData;
use Domain\Toolkits\Data\BuildTargetData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ImageBuildFailureData;
use Domain\Toolkits\Data\ProgramProbeData;
use Domain\Toolkits\Data\RecordAttemptStepData;
use Domain\Toolkits\Data\RetryToolkitBuildData;
use Domain\Toolkits\Data\SealData;
use Domain\Toolkits\Data\ToolDefinitionData;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Dto\AttemptEnd;
use Domain\Toolkits\Dto\AvailableProgram;
use Domain\Toolkits\Dto\BoundedProgramOutput;
use Domain\Toolkits\Dto\BuildRequest;
use Domain\Toolkits\Dto\BuildWork;
use Domain\Toolkits\Dto\BuildWorker;
use Domain\Toolkits\Dto\ImageBuildOutcome;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Events\ToolkitBuildChanged;
use Domain\Toolkits\Events\ToolkitBuildStepFinished;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\Concerns\Api\ToolkitBuildRelationApi;
use Domain\Toolkits\Resources\ToolkitBuildResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * The build of one set of toolkits for one target, named by their digests: its status, the attempt in hand and the one
 * whose image starts may use, with every attempt and program check it made.
 *
 * @property string $id
 * @property string $target_digest
 * @property string $selection_digest
 * @property BuildTargetData $target
 * @property BuildStatus $status
 * @property int $version
 * @property ClearableOption<int> $active_attempt
 * @property ClearableOption<int> $published_attempt
 * @property int $recoveries
 * @property ClearableOption<string> $queued_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ToolkitManifestData $manifest
 * @property list<string> $waiting_actor_ids
 * @property-read Collection<int, ToolkitAttempt> $attempts
 * @property-read int|null $attempts_count
 * @property-read Collection<int, ToolkitProbe> $probes
 * @property-read int|null $probes_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forSelection(string $selectionDigest)
 * @method static \App\Engine\Domains\ModelQuery<static> forSelections(list<string> $selectionDigests)
 * @method static \App\Engine\Domains\ModelQuery<static> forTarget(string $targetDigest)
 * @method static \App\Engine\Domains\ModelQuery<static> forTargets(list<string> $targetDigests)
 * @method static \App\Engine\Domains\ModelQuery<static> inWork()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newestOfEachSelection()
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> oldestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> problems()
 * @method static \App\Engine\Domains\ModelQuery<static> published()
 * @method static \App\Engine\Domains\ModelQuery<static> publishedFor(string $provider, \App\Engine\Drivers\Data\DriverImageData $previous)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> retakeable()
 * @method static \App\Engine\Domains\ModelQuery<static> unsealed()
 * @method static \App\Engine\Domains\ModelQuery<static> withoutWorkerAt(\Carbon\CarbonInterface $time)
 *
 * @mixin \Eloquent
 */
#[Table('toolkit_builds')]
#[WithoutPolicy('A build is only tried again.')]
final class ToolkitBuild extends RootModel
{
    use ToolkitBuildRelationApi;

    /**
     * How often a build is queued again by itself after its worker stopped halfway.
     */
    private const int AUTOMATIC_RECOVERY_LIMIT = 1;

    /**
     * How often a build may have been queued again when an image in use still takes it up once more.
     */
    private const int RETAKE_LIMIT = 2;

    /**
     * For how many days after it was queued an interrupted build is still taken up.
     */
    private const int RETAKE_DAYS = 14;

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
        'status' => BuildStatus::Queued,
        'waiting_actor_ids' => '[]',
    ];

    /**
     * @column manifest \Domain\Toolkits\Data\ToolkitManifestData
     * @column status \Domain\Toolkits\Enums\BuildStatus
     * @column target \Domain\Toolkits\Data\BuildTargetData
     * @column active_attempt \App\Engine\Options\ClearableOption<int>
     * @column published_attempt \App\Engine\Options\ClearableOption<int>
     * @column queued_at \App\Engine\Options\ClearableOption<string>
     * @column waiting_actor_ids list<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'manifest' => ToolkitManifestData::class,
            'target' => BuildTargetData::class,
            'status' => BuildStatus::class,
            'version' => 'integer',
            'active_attempt' => ClearableOption::class,
            'published_attempt' => ClearableOption::class,
            'recoveries' => 'integer',
            'queued_at' => ClearableOption::class,
            'waiting_actor_ids' => 'array',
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

        $build->queued_at = now();

        $build->save();

        $build->raise(new ToolkitBuildChanged($build->id, $build->version, $build->status));

        return $build;
    }

    // ----------[ Mutations ]----------

    /**
     * Adds each agent that awaits this provider's build of the selection.
     */
    public function takeImageWaits(): void
    {
        $images = ToolkitImage::query()->withBuildWaits($this->selection_digest)->limit(500)->get();
        $provider = $this->target->provider;
        $waiting = $this->waiting_actor_ids;

        foreach ($images as $image) {
            $actors = $image->actorsAwaitingBuild($this->selection_digest, $provider);
            $waiting = [...$waiting, ...$actors];
        }

        $this->waiting_actor_ids = array_values(array_unique($waiting));

        if (! $this->status->isRunning()) {
            $this->finishImageWaits();
        }

        $this->save();
    }

    /**
     * Starts the next attempt for the worker that claims the build, while it is queued at that version and the worker
     * runs under the installed release; any other claim changes nothing.
     */
    public function claim(BuildWorker $worker, int $queuedVersion, string $release): void
    {
        if (! $this->isQueuedAt($queuedVersion) || $worker->release !== $release) {
            return;
        }

        $this->active_attempt = $this->createAttempt($worker)->number;

        $this->changeStatus(BuildStatus::Building);
    }

    /**
     * Keeps the step the attempt finished.
     */
    public function recordStep(ToolkitAttempt $attempt, RecordAttemptStepData $data): void
    {
        $attempt->recordStep($data);

        $this->raise(new ToolkitBuildStepFinished($this->id, $this->version, $this->status));
    }

    /**
     * Keeps the check the attempt made; the first one moves the build to Checking.
     */
    public function recordProbe(ToolkitAttempt $attempt, ProgramProbeData $probe): void
    {
        $this->createProbe($attempt, $probe);

        if ($this->status->is(BuildStatus::Building)) {
            $this->changeStatus(BuildStatus::Checking);
        }
    }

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
            ->filter(static fn (DriverImageData $image): bool => $image->imageDigest === $missingDigest)
            ->isDefined();

        if ($this->isInProgress() || ! $isLost) {
            return false;
        }

        $this->queueAgain();

        return true;
    }

    /**
     * Gives the published image that has no seal the image and seal it has now; one that is no longer published, or has
     * its seal already, stays as it is.
     */
    public function seal(SealData $data): void
    {
        $isWaiting = $this->publishedImage()
            ->filter(static fn (DriverImageData $image): bool => $image->lacksSeal())
            ->filter(static fn (DriverImageData $image): bool => $image->imageDigest === $data->unsealedDigest)
            ->isDefined();

        if (! $isWaiting) {
            return;
        }

        foreach ($this->published_attempt->flatMap($this->firstAttemptsNumbered(?)) as $attempt) {
            $attempt->seal($data);
        }

        $this->changeStatus($this->status);
    }

    /**
     * Picks up the build when nobody works on it any more, and gives whether it waits for a worker now. An attempt its
     * worker left halfway is interrupted; the first time the build is queued again by itself, after that only a retry
     * queues it.
     */
    public function resume(): bool
    {
        foreach ($this->abandonedAttempt() as $attempt) {
            $reason = Option::when(! $this->canTakeUpAgain(), __('toolkits.build.cut_off'));

            $attempt->interrupt($reason);

            $this->active_attempt->clear();

            $this->endCutOff();
        }

        return $this->status->is(BuildStatus::Queued);
    }

    /**
     * Queues an interrupted build once more, unless it was taken up so before. Gives whether it queued the build.
     */
    public function retake(): bool
    {
        if (! $this->status->is(BuildStatus::Interrupted) || $this->recoveries >= self::RETAKE_LIMIT) {
            return false;
        }

        $this->recoveries = $this->recoveries + 1;
        $this->queued_at = now();

        $this->changeStatus(BuildStatus::Queued);

        return true;
    }

    /**
     * Puts the build back in the queue, as another worker builds an image the attempt needs or its own worker is told to
     * stop. That counts as no recovery.
     */
    public function returnFrom(ToolkitAttempt $attempt): void
    {
        $attempt->interrupt();

        $this->active_attempt->clear();

        $this->queued_at = now();

        $this->changeStatus(BuildStatus::Queued);
    }

    /**
     * Ends the attempt with the outcome its checks prove, and publishes its image when starts may use it.
     */
    public function finish(ToolkitAttempt $attempt, AttemptEnd $end): void
    {
        $outcome = $this->checkedOutcome($attempt, $end);

        $output = $end->output->map(self::boundedOutputOf(...));

        $attempt->finish($outcome, $output);

        $this->active_attempt->clear();

        if ($outcome->isUsable()) {
            $this->published_attempt = $attempt->number;
        }

        if ($outcome->status->is(BuildStatus::Interrupted)) {
            $this->endCutOff();

            return;
        }

        $this->changeStatus($outcome->status);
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
        return $this->attempts()->withNumber($number);
    }

    /**
     * The checks of the attempt of the number, in the order they ended.
     *
     * @param  int  $attemptNumber
     * @return HasMany<ToolkitProbe, $this>
     */
    public function probesOfAttempt(int $attemptNumber): HasMany
    {
        return $this->probes()->withAttemptNumber($attemptNumber)->oldest()->oldest('id');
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
     * @param  BuildWorker  $worker
     * @param  CarbonImmutable  $deadline
     * @return Option<BuildWork>
     */
    public function workOwnedBy(BuildWorker $worker, CarbonImmutable $deadline): Option
    {
        $won = $this->active_attempt
            ->flatMap($this->firstAttemptsNumbered(?))
            ->filter(static fn (ToolkitAttempt $attempt): bool => $attempt->isHeldBy($worker, $worker->release));

        return $won->map($this->workOf(?, $worker, $deadline));
    }

    /**
     * The active attempt of the number, while the worker holds it under the installed release; none for a worker that
     * is late or strange.
     *
     * @param  BuildWorker  $worker
     * @param  int  $number
     * @param  string  $release
     * @return Option<ToolkitAttempt>
     */
    public function attemptHeldBy(BuildWorker $worker, int $number, string $release): Option
    {
        return $this->firstAttemptsNumbered($number)
            ->filter($this->isActive(...))
            ->filter(static fn (ToolkitAttempt $attempt): bool => $attempt->isHeldBy($worker, $release));
    }

    /**
     * The image new starts run on, with the command names whose tools passed every check; none while no attempt is
     * published.
     *
     * @return Option<DriverImageData>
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
        $failed = $this->failedTools();

        return $this->publishedProbes()
            ->where('is_essential', false)
            ->pluck('tool')
            ->diff($failed)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * The attempt started last.
     *
     * @return Option<ToolkitAttempt>
     */
    public function newestAttempt(): Option
    {
        if ($this->relationLoaded('attempts')) {
            return Option::fromValue($this->attempts->sortByDesc('number')->first());
        }

        return $this->firstAttemptsNumbered($this->countAttempts());
    }

    /**
     * What went wrong in the newest attempt as a user reads it: each command that did not run as it should with the end
     * of its output, and the end of what the build itself printed.
     */
    public function problemText(): string
    {
        $pieces = array_filter($this->problemPieces());

        return trim(implode("\n\n", $pieces));
    }

    /**
     * The keys of the tools a check of the newest attempt failed for; none before an attempt checked anything.
     *
     * @return list<string>
     */
    public function failedToolKeys(): array
    {
        $keys = [];

        foreach ($this->newestAttempt() as $attempt) {
            $keys = $this->probesIn($attempt->number)->filter->hasFailed()->pluck('tool')->unique()->values()->all();
        }

        return $keys;
    }

    /**
     * The command names of the tools the published attempt left out.
     *
     * @return list<string>
     */
    public function leftOutCommands(): array
    {
        return $this->commandsOf($this->failedTools());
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
     * The attempt the build counts on, when its worker left it halfway.
     *
     * @return Option<ToolkitAttempt>
     */
    private function abandonedAttempt(): Option
    {
        return $this->active_attempt->flatMap(
            fn (int $number): Option => $this->attemptsNumbered($number)->withoutWorkerAt(now())->option(),
        );
    }

    /**
     * What each failed check of the newest attempt printed, and the end of what the build itself printed.
     *
     * @return list<string>
     */
    private function problemPieces(): array
    {
        $pieces = [];

        foreach ($this->newestAttempt() as $attempt) {
            foreach ($this->probesIn($attempt->number)->reject->hasPassed() as $probe) {
                $pieces[] = $probe->problemText();
            }

            foreach ($attempt->tail as $tail) {
                $pieces[] = $tail;
            }
        }

        return $pieces;
    }

    /**
     * Queues a build that was cut off once more by itself; after that it stays interrupted until a retry.
     */
    private function endCutOff(): void
    {
        if (! $this->canTakeUpAgain()) {
            $this->changeStatus(BuildStatus::Interrupted);

            return;
        }

        $this->recoveries = $this->recoveries + 1;
        $this->queued_at = now();

        $this->changeStatus(BuildStatus::Queued);
    }

    /**
     * Whether a cut off build is still queued again by itself.
     */
    private function canTakeUpAgain(): bool
    {
        return $this->recoveries < self::AUTOMATIC_RECOVERY_LIMIT;
    }

    /**
     * Puts the build in the queue as if it were new: no attempt works on it, none is published, and it may recover by
     * itself once more.
     */
    private function queueAgain(): void
    {
        $this->recoveries = 0;

        $this->active_attempt->clear();
        $this->published_attempt->clear();

        $this->queued_at = now();

        $this->changeStatus(BuildStatus::Queued);
    }

    /**
     * The command names of these tools in the published attempt, in alphabetical order.
     *
     * @param  list<string>  $tools
     * @return list<string>
     */
    private function commandsOf(array $tools): array
    {
        return $this->publishedProbes()->whereIn('tool', $tools)->pluck('alias')->sort()->values()->all();
    }

    /**
     * The receipt a session keeps of the attempt's image.
     */
    private function receiptOf(ToolkitAttempt $attempt): DriverImageData
    {
        return DriverImageData::from([
            'selectionDigest' => $this->selection_digest,
            'providerDigest' => $this->target->providerDigest,
            'machine' => $this->target->machine,
            'platform' => $this->target->platform,
            'imageDigest' => $attempt->image_digest->get(),
            'proofDigest' => $attempt->proof_digest->get(),
            'sealDigest' => $attempt->seal_digest->map(strval(...)),
            'sealPaths' => $attempt->seal_paths->map(SealPaths::from(?)),
            'commands' => $this->commandsOf($this->publishedTools()),
        ]);
    }

    /**
     * Whether the build still waits for a worker at the version.
     */
    private function isQueuedAt(int $version): bool
    {
        return $this->status->is(BuildStatus::Queued) && $version === $this->version;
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
    private function checkedOutcome(ToolkitAttempt $attempt, AttemptEnd $end): AttemptOutcomeData
    {
        $probes = $this->getProbesOfAttempt($attempt->number);
        $failed = $probes->filter->hasFailed();
        $unfinished = $probes->reject->hasPassed();
        $isMissing = $end->imageDigest->isEmpty() || $probes->isEmpty();
        $hasIsEssentialFailure = $failed->contains(static fn (ToolkitProbe $probe): bool => $probe->is_essential);
        $refused = $failed->pluck('tool')->unique()->sort()->values()->all();

        $status = match (true) {
            $end->hasFailedInstall, $hasIsEssentialFailure => BuildStatus::Failed,
            $isMissing, $unfinished->count() > $failed->count() => BuildStatus::Interrupted,
            $failed->isNotEmpty() => BuildStatus::Partial,
            default => BuildStatus::Ready,
        };

        return AttemptOutcomeData::from([
            'status' => $status,
            'refusedTools' => $refused,
            'imageDigest' => $end->imageDigest,
            'proofDigest' => $this->proofDigestOf($status, $attempt, $probes, $end->imageDigest),
            'sealDigest' => $end->sealDigest,
            'sealPaths' => $end->sealPaths,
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
            return $this->probesIn($number);
        }

        return new Collection();
    }

    /**
     * The checks of the attempt in the order they ended, taken from those loaded with the build when they were.
     *
     * @param  int  $number
     * @return Collection<int, ToolkitProbe>
     */
    private function probesIn(int $number): Collection
    {
        if (! $this->relationLoaded('probes')) {
            return $this->getProbesOfAttempt($number);
        }

        return $this->probes->where('attempt_number', $number)
            ->sortBy([['created_at', 'asc'], ['id', 'asc']])
            ->values();
    }

    /**
     * The work of an attempt: what the build's choice installs on its target, under the worker's secret and release.
     */
    private function workOf(ToolkitAttempt $attempt, BuildWorker $worker, CarbonImmutable $deadline): BuildWork
    {
        $entries = $this->manifest->entries;

        $steps = array_filter($entries, static fn (FrozenEntryData $entry): bool => $entry->installsFiles());
        $lineSteps = array_filter($entries, static fn (FrozenEntryData $entry): bool => $entry->runsLines());
        $programs = self::programsOf($entries);
        $installed = array_filter($programs, static fn (AvailableProgram $program): bool => $program->isInstalled);

        return BuildWork::builder()
            ->buildId($this->id)
            ->number($attempt->number)
            ->secret($worker->secret)
            ->release($worker->release)
            ->provider($this->target->provider)
            ->platform($this->target->platform)
            ->steps(array_values($steps))
            ->lineSteps(array_values($lineSteps))
            ->exports(array_column($installed, 'path', 'name'))
            ->programs($programs)
            ->baseCommands(self::baseCommandsOf($entries))
            ->deadline($deadline)
            ->build();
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
            if ($entry->isOnBase()) {
                $commands = [...$commands, ...array_keys($entry->stepExports())];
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

        if (! $status->isRunning()) {
            $this->finishImageWaits();
        }

        $this->save();

        $this->raise(new ToolkitBuildChanged($this->id, $this->version, $this->status));
    }

    /**
     * Records this provider's final outcome for the images awaiting it and clears the recipients.
     */
    private function finishImageWaits(): void
    {
        if ($this->waiting_actor_ids === []) {
            return;
        }

        $outcome = new ImageBuildOutcome(
            $this->selection_digest,
            $this->target->provider,
            $this->waiting_actor_ids,
            $this->imageWaitFailure(),
        );

        $images = ToolkitImage::query()->withBuildWaits($this->selection_digest)->limit(500)->get();

        foreach ($images as $image) {
            $image->finishBuildWaits($outcome);
        }

        $this->waiting_actor_ids = [];
    }

    /**
     * The provider's failure for an image notice, if the build ended without a usable image.
     *
     * @return Option<ImageBuildFailureData>
     */
    private function imageWaitFailure(): Option
    {
        if (! $this->status->isProblem()) {
            return new None();
        }

        $line = Str::before($this->problemText(), "\n");
        $reason = Option::fromValue($line)->getOrCall($this->status->label(...));
        $failure = new ImageBuildFailureData($this->target->provider, $reason);

        return Option::fromValue($failure);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the builds to those of the toolkits with the digest.
     *
     * @param  Builder<self>  $query
     * @param  string  $selectionDigest
     */
    #[Scope]
    protected function forSelection(Builder $query, string $selectionDigest): void
    {
        $query->where('selection_digest', $selectionDigest);
    }

    /**
     * Limits the builds to those for the target with the digest.
     *
     * @param  Builder<self>  $query
     * @param  string  $targetDigest
     */
    #[Scope]
    protected function forTarget(Builder $query, string $targetDigest): void
    {
        $query->where('target_digest', $targetDigest);
    }

    /**
     * Limits the builds to those for the targets with the digests.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $targetDigests
     */
    #[Scope]
    protected function forTargets(Builder $query, array $targetDigests): void
    {
        $query->whereIn('target_digest', $targetDigests);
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
     * Limits the builds to those with an attempt that passed its checks.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_attempt');
    }

    /**
     * Limits the builds to those whose published image has no seal.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unsealed(Builder $query): void
    {
        $readNow = '%"reading":"'.ImageSealReader::READING.'"%';

        $query->published()->whereHas('attempts', static function (Builder $attempt) use ($readNow): void {
            $attempt->whereColumn('toolkit_attempts.number', 'toolkit_builds.published_attempt')
                ->where(static fn (Builder $seal): Builder => $seal->whereNull('seal_digest')
                    ->orWhere('seal_paths', 'not like', $readNow));
        });
    }

    /**
     * Limits published builds to the provider and Docker host of the conversation.
     *
     * @param  Builder<self>  $query
     * @param  string  $provider
     * @param  DriverImageData  $previous
     */
    #[Scope]
    protected function publishedFor(Builder $query, string $provider, DriverImageData $previous): void
    {
        $query->published()
            ->where('target->provider', $provider)
            ->where('target->machine', $previous->machine)
            ->where('target->platform', $previous->platform);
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
     * Keeps only the newest build of each set of toolkits.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestOfEachSelection(Builder $query): void
    {
        $query->distinct('selection_digest')->orderBy('selection_digest')->newestFirst();
    }

    /**
     * Limits the builds to those of the sets of toolkits with the digests.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $selectionDigests
     */
    #[Scope]
    protected function forSelections(Builder $query, array $selectionDigests): void
    {
        $query->whereIn('selection_digest', $selectionDigests);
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
     * worker that is gone or whose time ran out; the oldest first.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function withoutWorkerAt(Builder $query, CarbonInterface $time): void
    {
        $latestQueueTime = $time->copy()->subMinutes(self::QUEUE_MINUTES);

        $query->whereHas('attempts', static fn (Builder $attempts): Builder => $attempts->withoutWorkerAt($time));

        $query->orWhere(static function (Builder $waiting) use ($latestQueueTime): void {
            $waiting->where('status', BuildStatus::Queued)->where('queued_at', '<=', $latestQueueTime);
        });

        $query->orderBy('queued_at')->orderBy('id');
    }

    /**
     * Limits the builds to the interrupted ones without an image that may still be taken up once more, queued lately.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function retakeable(Builder $query): void
    {
        $query->where('status', BuildStatus::Interrupted)
            ->whereNull('published_attempt')
            ->where('recoveries', '<', self::RETAKE_LIMIT)
            ->where('queued_at', '>=', now()->subDays(self::RETAKE_DAYS));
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
}
