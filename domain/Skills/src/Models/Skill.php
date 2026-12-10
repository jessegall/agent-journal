<?php

declare(strict_types=1);

namespace Domain\Skills\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Events\SkillCreated;
use Domain\Skills\Events\SkillDeleted;
use Domain\Skills\Events\SkillUpdated;
use Domain\Skills\Exceptions\SkillRefused;
use Domain\Skills\Resources\SkillResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Optional;

/**
 * Instructions an agent reads before a kind of work: a name, when to read it, and its Markdown body. The root of the Skills domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $name
 * @property string $description
 * @property string $body
 */
#[Table('skills')]
final class Skill extends RootModel
{
    private const int NAME_MAX_LENGTH = 120;

    // ----------[ Constructors ]----------

    /**
     * A new skill with the next skill number.
     */
    public static function create(Actor $actor, CreateSkillData $data): self
    {
        $label = trim($data->name);
        self::assertValidName($label);

        $skill = new self();
        $skill->actor_id = $actor->getKey();
        $skill->number = self::nextNumber();
        $skill->name = $label;
        $skill->description = $data->description;
        $skill->body = $data->body;
        $skill->save();
        $skill->raise(new SkillCreated($skill->id, $skill->number));

        return $skill;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the skill by the given values and raises its update event.
     */
    public function updateWith(UpdateSkillData $data): void
    {
        if (! $data->name instanceof Optional) {
            $this->name = trim($data->name);
            self::assertValidName($this->name);
        }

        if (! $data->description instanceof Optional) {
            $this->description = $data->description;
        }

        if (! $data->body instanceof Optional) {
            $this->body = $data->body;
        }

        $this->save();
        $this->raise(new SkillUpdated($this->id, $this->number));
    }

    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new SkillDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    public function asResource(): SkillResource
    {
        return SkillResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a name that is empty or too long.
     */
    private static function assertValidName(string $value): void
    {
        if ($value === '' || mb_strlen($value) > self::NAME_MAX_LENGTH) {
            throw SkillRefused::invalidName($value);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The next value of the skill sequence: journal-wide, never given twice, gaps allowed after a rollback.
     */
    private static function nextNumber(): int
    {
        $next = new self()->getConnection()->selectOne("select nextval('skills_number_seq') as number");

        return (int) $next->number;
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the skills by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * Keeps the skills whose name holds the words.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $query->whereLike('name', '%'.$words.'%');
    }
}
