<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\KeyedActor;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Resources\DriverRunResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * One launch of an actor's program, named by the token its hooks call with: the engine's own root.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $subject
 * @property string $token_hash
 */
#[Table('driver_runs')]
final class DriverRun extends RootModel
{
    // ----------[ Constructors ]----------

    /**
     * Creates the driver run with the hash of its token.
     */
    public static function create(Actor $actor, string $subject, string $token): self
    {
        $run = new self();
        $run->actor_id = $actor->getKey();
        $run->subject = $subject;
        $run->token_hash = self::hashOf($token);
        $run->save();

        return $run;
    }

    // ----------[ Mutations ]----------

    /**
     * Hears one hook call of the run; the call is heard by the rest of the journal once it is recorded.
     */
    public function hear(HookCall $call): void
    {
        $this->touch();
        $this->raise(new HookCalled($this->id, $this->actor_id, $this->subject, $call->event, $call->toolName, $call->shell));
    }

    // ----------[ Getters ]----------

    /**
     * The actor the run belongs to.
     */
    public function actor(): Actor
    {
        return new KeyedActor($this->actor_id);
    }

    public function asResource(): DriverRunResource
    {
        return DriverRunResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * The hash a run's token is stored as.
     */
    public static function hashOf(string $token): string
    {
        return hash('sha256', $token);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the runs to the one that holds the token.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withToken(Builder $query, string $token): void
    {
        $query->where('token_hash', self::hashOf($token));
    }
}
