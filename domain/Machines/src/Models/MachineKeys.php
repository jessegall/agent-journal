<?php

declare(strict_types=1);

namespace Domain\Machines\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use Domain\Machines\Dto\MadeMachineKeys;
use Domain\Machines\Resources\MachineKeysResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Support\Carbon;
use Override;

/**
 * The keys the journal proves itself and signs with, in the one row there is. Each secret half is sealed.
 *
 * @property string $id
 * @property string $journal_key_reference
 * @property string $journal_key_digest
 * @property string $order_key_reference
 * @property string $order_key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('machine_keys')]
final class MachineKeys extends RootModel
{
    /**
     * The id of the one row, so a second one can never be written.
     */
    public const string ONLY_ID = '00000000000000000000000000';

    /**
     * @var list<string>
     */
    protected $hidden = ['journal_key_reference', 'order_key_reference', 'order_key'];

    // ----------[ Constructors ]----------

    /**
     * Keeps the keys that were made and sealed for the journal.
     */
    public static function create(MadeMachineKeys $made): self
    {
        $keys = new self();

        $keys->fillFromData($made);

        $keys->id = self::ONLY_ID;

        $keys->save();

        return $keys;
    }

    // ----------[ Getters ]----------

    /**
     * Whom both secret halves are sealed for: these keys, which are of the journal and of no user.
     */
    public static function secretOwner(): string
    {
        return RecordReference::to(self::class, self::ONLY_ID)->toText();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): MachineKeysResource
    {
        return MachineKeysResource::from($this);
    }
}
