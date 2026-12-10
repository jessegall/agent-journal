<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Events\ProfileCreated;
use Domain\Profiles\Events\ProfileDeleted;
use Domain\Profiles\Events\ProfileUpdated;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Resources\ProfileResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Optional;

/**
 * The settings an agent starts with: which program and model it runs on, and the brief it starts from. The root of the Profiles domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $name
 * @property string $program
 * @property string $model
 * @property string $brief
 */
#[Table('profiles')]
final class Profile extends RootModel
{
    private const int NAME_MAX_LENGTH = 120;

    // ----------[ Constructors ]----------

    /**
     * A new profile with the next profile number.
     */
    public static function create(Actor $actor, CreateProfileData $data): self
    {
        $label = trim($data->name);
        self::assertValidName($label);

        $profile = new self();
        $profile->actor_id = $actor->getKey();
        $profile->number = self::nextNumber();
        $profile->name = $label;
        $profile->program = $data->program;
        $profile->model = $data->model;
        $profile->brief = $data->brief;
        $profile->save();
        $profile->raise(new ProfileCreated($profile->id, $profile->number));

        return $profile;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the profile by the given values and raises its update event.
     */
    public function updateWith(UpdateProfileData $data): void
    {
        if (! $data->name instanceof Optional) {
            $this->name = trim($data->name);
            self::assertValidName($this->name);
        }

        if (! $data->program instanceof Optional) {
            $this->program = $data->program;
        }

        if (! $data->model instanceof Optional) {
            $this->model = $data->model;
        }

        if (! $data->brief instanceof Optional) {
            $this->brief = $data->brief;
        }

        $this->save();
        $this->raise(new ProfileUpdated($this->id, $this->number));
    }

    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new ProfileDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    public function asResource(): ProfileResource
    {
        return ProfileResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a name that is empty or too long.
     */
    private static function assertValidName(string $value): void
    {
        if ($value === '' || mb_strlen($value) > self::NAME_MAX_LENGTH) {
            throw ProfileRefused::invalidName($value);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The next value of the profile sequence: journal-wide, never given twice, gaps allowed after a rollback.
     */
    private static function nextNumber(): int
    {
        $next = new self()->getConnection()->selectOne("select nextval('profiles_number_seq') as number");

        return (int) $next->number;
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the profiles by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * Keeps the profiles whose name holds the words.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $query->whereLike('name', '%'.$words.'%');
    }
}
