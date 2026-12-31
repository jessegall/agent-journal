<?php

declare(strict_types=1);

namespace Domain\Screenshots\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Screenshots\Enums\BrowserState;
use Domain\Screenshots\Events\BrowserInstallChanged;
use Domain\Screenshots\Events\BrowserInstalled;
use Domain\Screenshots\Events\BrowserInstallEvent;
use Domain\Screenshots\Resources\BrowserInstallResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * The browser a chat asked for, which its user installs.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $actor_id
 * @property BrowserState $state
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> installable()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waiting()
 *
 * @mixin \Eloquent
 */
#[Table('browser_installs')]
#[ReloadSignal(BrowserInstallEvent::class)]
final class BrowserInstall extends RootModel
{
    use BelongsToOneActor;

    /**
     * The most chats that are told at once that the browser is there.
     */
    private const int TOLD_LIMIT = 100;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return ['state' => BrowserState::class];
    }

    // ----------[ Constructors ]----------

    /**
     * Asks in the chat for the browser, or gives the one asked for there.
     */
    public static function create(Actor $actor, string $inboxId): self
    {
        $install = self::query()->where('inbox_id', $inboxId)->option()->getOrCall(static fn (): self => new self());

        $install->inbox_id = $inboxId;
        $install->setActor($actor);

        // A browser that was installed and is gone again is asked for anew.
        $isInstalling = $install->exists && $install->state->is(BrowserState::Installing);

        $install->state = $isInstalling ? BrowserState::Installing : BrowserState::Asked;

        if ($install->isDirty()) {
            $install->save();

            $install->announce();
        }

        return $install;
    }

    // ----------[ Mutations ]----------

    /**
     * Notes that the installation started.
     */
    public function start(): void
    {
        $this->moveTo(BrowserState::Installing);
    }

    /**
     * Notes that the installation did not end well.
     */
    public function fail(): void
    {
        $this->moveTo(BrowserState::Failed);
    }

    /**
     * Notes for each chat that asked that the browser is there, and for the agent that waits for it.
     */
    public static function installed(): void
    {
        foreach (self::query()->waiting()->limit(self::TOLD_LIMIT)->get() as $install) {
            $install->state = BrowserState::Installed;

            $install->save();

            $install->raise(new BrowserInstalled($install->id, $install->inbox_id, $install->actor_id));
        }
    }

    // ----------[ Predicates ]----------

    /**
     * Whether its user can ask for the installation now.
     */
    public function isInstallable(): bool
    {
        return $this->state->isOneOf(BrowserState::Asked, BrowserState::Failed);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): BrowserInstallResource
    {
        return BrowserInstallResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Keeps the state and says that it changed.
     */
    private function moveTo(BrowserState $state): void
    {
        $this->state = $state;

        $this->save();

        $this->announce();
    }

    /**
     * Says that it changed.
     */
    private function announce(): void
    {
        $this->raise(new BrowserInstallChanged($this->id, $this->inbox_id));
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the installations to those of chats that still wait for the browser.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->whereIn('state', [BrowserState::Asked, BrowserState::Installing, BrowserState::Failed]);
    }

    /**
     * Limits the installations to those a user can start now.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function installable(Builder $query): void
    {
        $query->whereIn('state', [BrowserState::Asked, BrowserState::Failed]);
    }
}
