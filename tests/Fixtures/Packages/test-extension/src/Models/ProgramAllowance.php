<?php

declare(strict_types=1);

namespace Domain\TestExtension\Models;

use App\Authorization\WithoutPolicy;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\TestExtension\Resources\ProgramAllowanceResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Override;

/**
 * The user who switched on that the extension may add programs; only the newest one is kept.
 *
 * @property string $id
 * @property string $actor_id
 */
#[Table('test_extension_program_allowances')]
#[WithoutPolicy('Only the journal writes it, as the user flips the setting, and only the extension reads it.')]
final class ProgramAllowance extends RootModel
{
    use BelongsToOneActor;

    // ----------[ Constructors ]----------

    /**
     * Keeps the user in place of the one kept before.
     */
    public static function keep(Actor $user): void
    {
        self::query()->limit(1)->get()->each->delete();

        $allowance = new self();

        $allowance->setActor($user);

        $allowance->save();
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProgramAllowanceResource
    {
        return ProgramAllowanceResource::from($this);
    }
}
