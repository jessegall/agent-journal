<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Attributes\TextColumns;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Contracts\TextRevision;
use App\Engine\Domains\Exceptions\WrittenTextRefused;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Texts\TextFileDisk;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Optional;

/**
 * Keeps every version of the text of a record, and counts each change of its title or body in text_version. Each save of
 * an agent is a version, and what a user goes on writing soon after changes the newest one, as the editor saves by itself.
 *
 * @template TRevision of ChildModel&TextRevision
 */
trait KeepsRevisions
{
    /**
     * The minutes after a save within which the same user goes on with the version it made.
     */
    private const int REVISION_MINUTES = 30;

    /**
     * The most versions the history lists.
     */
    private const int HISTORY_MAXIMUM = 50;

    /**
     * Deletes the pictures and files of a text once its deletion is saved.
     */
    protected static function bootKeepsRevisions(): void
    {
        static::deleted(self::deleteFilesOf(...));
    }

    /**
     * The title as it is written; blank while it has none.
     */
    public function writtenTitle(): string
    {
        return $this->writtenIn(TextColumns::of($this)->title);
    }

    /**
     * The body as it is written; blank while it has none.
     */
    public function writtenBody(): string
    {
        return $this->writtenIn(TextColumns::of($this)->body);
    }

    /**
     * What is written in the column; blank while nothing is.
     */
    private function writtenIn(string $column): string
    {
        return Option::ensure($this->getAttribute($column))->getOrElse(self::EMPTY_TEXT);
    }

    /**
     * The title, or the word that stands in its place while it is not written yet.
     */
    public function shownTitle(): string
    {
        return Option::fromValue($this->writtenTitle())->getOrElse(__('core.editor.title_placeholder'));
    }

    /**
     * Which version of the title and the body this is.
     */
    public function textVersion(): int
    {
        return $this->text_version;
    }

    /**
     * When the record was changed last.
     */
    public function changedAt(): Carbon
    {
        return $this->updated_at;
    }

    /**
     * The actor who wrote in it last; none for a text nobody wrote in.
     *
     * @return Option<string>
     */
    public function lastWriterId(): Option
    {
        return $this->findNewestRevision()->map(static fn (TextRevision $revision): string => $revision->actor_id);
    }

    /**
     * Whether the journal wrote it itself; no text is, unless its record says so.
     */
    public function isShipped(): bool
    {
        return false;
    }

    /**
     * The number of its newest version; 0 while nobody wrote in it.
     */
    public function newestRevisionNumber(): int
    {
        return $this->findNewestRevision()
            ->map(static fn (TextRevision $revision): int => $revision->number)
            ->getOrElse(0);
    }

    /**
     * The version with the number.
     *
     * @param  int  $number
     * @return Option<TRevision>
     */
    public function findRevision(int $number): Option
    {
        return Option::fromValue($this->revisions()->withNumber($number)->first());
    }

    /**
     * Its newest versions, the newest first, without their texts.
     *
     * @return Collection<int, TRevision>
     */
    public function newestRevisions(): Collection
    {
        $link = $this->revisions();

        return $link->newestNumberFirst()->limit(self::HISTORY_MAXIMUM)->get([
            'id',
            $link->getForeignKeyName(),
            'number',
            'actor_id',
            'created_at',
        ]);
    }

    /**
     * Refuses words that were written on a version somebody changed since; words without a version are always taken.
     */
    protected function assertNewestText(int|Optional $writtenOn): void
    {
        if (! $writtenOn instanceof Optional && $writtenOn !== $this->text_version) {
            throw WrittenTextRefused::changed($this->shownTitle());
        }
    }

    /**
     * Refuses a text that has no title yet.
     */
    protected function assertTitled(): void
    {
        if (Option::fromValue($this->writtenTitle())->isEmpty()) {
            throw WrittenTextRefused::withoutTitle();
        }
    }

    /**
     * Saves the record, and keeps its text when it changed: in the newest version while the same user goes on writing, or
     * else in a new one.
     */
    protected function saveText(Actor $actor, bool $isNewRevision = false): void
    {
        $columns = TextColumns::of($this);
        $isRewritten = $this->isDirty($columns->all());
        $newest = $this->findNewestRevision()->filterNot(static fn (): bool => $isNewRevision);
        $recent = $newest->filter($this->isRecent(?, $actor));

        if ($this->isDirty([$columns->title, $columns->body])) {
            $this->text_version++;
        }

        $this->save();

        if (! $isRewritten) {
            return;
        }

        foreach ($recent as $revision) {
            $revision->keepTextOf($this);

            return;
        }

        $this->createRevision($actor);
    }

    /**
     * Takes over the text of one of its versions, without saving it.
     */
    protected function setTextOf(ChildModel&TextRevision $revision): void
    {
        foreach (TextColumns::of($this)->all() as $column) {
            $this->setAttribute($column, $revision->getAttribute($column));
        }
    }

    /**
     * Deletes the pictures and files of the text.
     */
    private static function deleteFilesOf(RootModel $text): void
    {
        $files = Container::getInstance()->make(TextFileDisk::class);

        $files->deleteAllOf($text);
    }

    /**
     * The version with the newest text.
     *
     * @return Option<TRevision>
     */
    private function findNewestRevision(): Option
    {
        return Option::fromValue($this->revisions()->newestNumberFirst()->first());
    }

    /**
     * Whether the actor is a user who is still writing the version.
     */
    private function isRecent(TextRevision $revision, Actor $actor): bool
    {
        $isOfActor = $revision->actor_id === $actor->actorId();

        $isFresh = $this->updated_at->isAfter(now()->subMinutes(self::REVISION_MINUTES));

        return $isOfActor && $isFresh && new UserActorType()->includes($actor);
    }

    /**
     * Limits the records to those somebody wrote in, so an empty draft is not listed.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function written(Builder $query): void
    {
        $query->whereHas('revisions');
    }

    /**
     * Limits the records to those nobody wrote a word in.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function withoutText(Builder $query): void
    {
        $query->whereDoesntHave('revisions');
    }
}
