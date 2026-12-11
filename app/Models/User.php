<?php

declare(strict_types=1);

namespace App\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Events\UserCreated;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * A user who signs in, on Laravel's default login; signed in, they act in the journal as this actor.
 *
 * @property string $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withIds(list<string> $ids)
 *
 * @mixin \Eloquent
 */
#[Table('users')]
final class User extends Authenticatable implements Actor
{
    use HasUlids;

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    // ----------[ Constructors ]----------

    /**
     * The journal's first user.
     */
    public static function createFirst(string $name, string $email, string $password): self
    {
        $user = new self();
        $user->name = $name;
        $user->email = $email;
        $user->password = $password;
        $user->save();
        event(new UserCreated($user->getKey()));

        return $user;
    }

    // ----------[ Getters ]----------

    public function getKey(): string
    {
        return (string) parent::getKey();
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the users with these ids.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function withIds(Builder $query, array $ids): void
    {
        $query->whereIn('id', $ids);
    }
}
