<?php

declare(strict_types=1);

namespace App\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Events\UserCreated;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Foundation\Auth;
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
 * @property string $first_name
 * @property string $last_name
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('users')]
final class User extends Auth\User implements Actor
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
    public static function createFirst(string $firstName, string $lastName, string $email, string $password): self
    {
        $user = new self();
        $user->first_name = $firstName;
        $user->last_name = $lastName;
        $user->name = trim("{$firstName} {$lastName}");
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

}
