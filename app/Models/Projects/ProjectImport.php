<?php

declare(strict_types=1);

namespace App\Models\Projects;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Concerns\OrdersById;
use App\Events\Connections\ProjectImportCloning;
use App\Events\Connections\ProjectImportFinished;
use App\Events\Connections\ProjectImportRequested;
use App\Models\Support\JournalModel;
use App\Models\Support\ProjectMembership;
use App\Projects\Enums\ProjectImportStatus;
use App\Projects\Exceptions\ProjectImportRefused;
use App\Records\Contracts\ReadableModel;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Container\Container;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * One import of a public repository into a project the journal hosts: who asked under which request key, the journal
 * host whose volume holds it, the repository and the label it is shown by, the volume named by the import's own id,
 * the current attempt, and where it stands; the project and environment are set together once it is published.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $request_key
 * @property string $host_id
 * @property string $repository
 * @property string $label
 * @property string $volume
 * @property int $attempt
 * @property ProjectImportStatus $status
 * @property string|null $failure
 * @property string|null $project_id
 * @property string|null $environment_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class ProjectImport extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;
    use OrdersById;
    use ProjectMembership;

    /**
     * The most of a failure's words an import keeps.
     */
    public const int FAILURE_MAXIMUM = 500;

    /**
     * The most imports one page lists.
     */
    public const int PAGE_MAXIMUM = 25;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempt' => 'integer',
            'status' => ProjectImportStatus::class,
        ];
    }

    // ----------[ Mutations ]----------

    /**
     * Tries a failed import again under a new attempt, so a completion of the earlier one is ignored.
     *
     * @throws ProjectImportRefused when the import did not fail
     */
    public function nextAttempt(): void
    {
        if ($this->status !== ProjectImportStatus::Failed) {
            throw ProjectImportRefused::notFailed($this->id);
        }

        $this->requestClone();
    }

    /**
     * The clone of the current attempt began on its host.
     */
    public function markCloning(): void
    {
        $this->status = ProjectImportStatus::Cloning;
        $this->saveAndAssert();
        $this->raise(new ProjectImportCloning($this->id));
    }

    /**
     * Keeps why the import failed, in a bounded safe text, so its owner may try again.
     */
    public function recordFailure(string $reason): void
    {
        $this->status = ProjectImportStatus::Failed;
        $printable = (string) preg_replace('/[^\P{C}\n]+/u', '', $reason);
        $this->failure = Str::limit(trim($printable), self::FAILURE_MAXIMUM - 3);
        $this->announceFinish();
    }

    /**
     * Publishes the import as its project and environment, set together.
     */
    public function finish(Project $project, Environment $environment): void
    {
        $this->status = ProjectImportStatus::Ready;
        $this->failure = null;
        $this->project_id = $project->id;
        $this->environment_id = $environment->id;
        $this->announceFinish();
    }

    // ----------[ Predicates ]----------

    public function isReady(): bool
    {
        return $this->status === ProjectImportStatus::Ready;
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a completion of an attempt that is no longer the current one.
     *
     * @throws ProjectImportRefused
     */
    public function assertCurrentAttempt(int $attempt): void
    {
        if ($attempt !== $this->attempt) {
            throw ProjectImportRefused::obsoleteAttempt($this->id, $attempt);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Raises the attempt and asks for its clone once the save commits.
     */
    private function requestClone(): void
    {
        $this->attempt++;
        $this->status = ProjectImportStatus::Pending;
        $this->failure = null;
        $this->saveAndAssert();
        $this->raise(new ProjectImportRequested($this->id, $this->attempt));
    }

    /**
     * Saves the ended import and says how it ended, once the save commits.
     */
    private function announceFinish(): void
    {
        $this->saveAndAssert();
        $this->raise(new ProjectImportFinished($this->id, $this->status));
    }

    /**
     * The label a repository is shown by: its name, without .git.
     */
    private static function labelOf(string $repository): string
    {
        $name = basename(rtrim((string) parse_url($repository, PHP_URL_PATH), '/'));

        return Str::limit(Str::replaceEnd('.git', '', $name), 197) ?: 'Imported project';
    }

    private static function installationName(): string
    {
        return Container::getInstance()->make('config')->string('journal.agents.installation_name');
    }

    // ----------[ Queries ]----------

    /**
     * The owner's import of the repository on the journal host under the request key, reserved before any Docker work
     * and cloned once this commits; the same key with the same repository and host is the import made first, and with
     * another one it is refused.
     *
     * @throws ProjectImportRefused when the key was used for another import
     */
    public static function reserve(ActorReference $owner, string $requestKey, string $repository, string $hostId): self
    {
        $existing = self::query()
            ->where('actor_type', $owner->type)
            ->where('actor_id', $owner->id)
            ->where('request_key', $requestKey)
            ->first();

        if ($existing !== null) {
            if ($existing->repository !== $repository || $existing->host_id !== $hostId) {
                throw ProjectImportRefused::keyReused($requestKey);
            }

            return $existing;
        }

        $import = new self();
        $import->id = strtolower((string) Str::ulid());
        $import->actor_type = $owner->type;
        $import->actor_id = $owner->id;
        $import->request_key = $requestKey;
        $import->host_id = $hostId;
        $import->repository = $repository;
        $import->label = self::labelOf($repository);
        $import->volume = self::installationName()."-project-{$import->id}";
        $import->attempt = 0;
        $import->requestClone();

        return $import;
    }

    public static function findLockedById(string $id): self
    {
        return self::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    /**
     * The published import of this id, none before it is published.
     */
    public static function findReadyById(string $id): self|null
    {
        return self::query()->whereKey($id)->where('status', ProjectImportStatus::Ready)->first();
    }

    /**
     * The import of this attempt, none once another attempt replaced it.
     */
    public static function findForAttempt(string $id, int $attempt): self|null
    {
        return self::query()->whereKey($id)->where('attempt', $attempt)->first();
    }

    /**
     * The owner's imports that have not ended, oldest first, a page at a time.
     *
     * @return CursorPaginator<int, self>
     */
    public static function findOpenPageOf(ActorReference $owner, string|null $cursor): CursorPaginator
    {
        return self::query()
            ->ofActor($owner)
            ->nonterminal()
            ->orderBy('id')
            ->cursorPaginate(self::PAGE_MAXIMUM, cursor: $cursor);
    }

    /**
     * The owner's imports, newest first, a page at a time.
     *
     * @return CursorPaginator<int, self>
     */
    public static function findPageOf(ActorReference $owner, string|null $cursor): CursorPaginator
    {
        return self::query()->ofActor($owner)->orderByDesc('id')->cursorPaginate(self::PAGE_MAXIMUM, cursor: $cursor);
    }

    /**
     * The imports of any owner that have not ended and have not moved since the time given, oldest first.
     *
     * @return list<self>
     */
    public static function findNonterminalBefore(CarbonImmutable $before, int $limit): array
    {
        return array_values(self::query()
            ->nonterminal()
            ->where('updated_at', '<', $before)
            ->orderBy('updated_at')
            ->limit($limit)
            ->get()
            ->all());
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofActor(Builder $query, ActorReference $owner): void
    {
        $query->where('actor_type', $owner->type)->where('actor_id', $owner->id);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function nonterminal(Builder $query): void
    {
        $query->whereIn('status', [ProjectImportStatus::Pending, ProjectImportStatus::Cloning]);
    }
}
