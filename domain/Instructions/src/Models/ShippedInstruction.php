<?php

declare(strict_types=1);

namespace Domain\Instructions\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\ComesShipped;
use App\Engine\Domains\Contracts\ShippedRecord;
use App\Engine\Domains\Data\ShippedPartsData;
use App\Engine\Domains\Data\ShippedPartValueData;
use App\Engine\Domains\Dto\ShippedVersion;
use App\Engine\Domains\RootModel;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Options\ClearableOption;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Instructions\Data\UpdateShippedInstructionData;
use Domain\Instructions\Events\ShippedInstructionChanged;
use Domain\Instructions\Resources\ShippedInstructionResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Support\Carbon;
use Override;

/**
 * A piece of instructions the journal or a domain ships, which a user may change.
 *
 * @property string $id
 * @property string $name
 * @property string $body
 * @property string $shipped_key
 * @property array<array-key, mixed> $shipped_digests
 * @property array<array-key, mixed> $offered_digests
 * @property array<array-key, mixed> $changed_parts
 * @property array<array-key, mixed> $replaced_parts
 * @property ClearableOption<string> $removed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> changedFromShipped()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> removed()
 * @method static \App\Engine\Domains\ModelQuery<static> shippedAs(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> shippedOutside(list<string> $keys)
 * @method static \App\Engine\Domains\ModelQuery<static> shippedUnder(list<string> $keys)
 * @method static \App\Engine\Domains\ModelQuery<static> unchanged()
 * @method static \App\Engine\Domains\ModelQuery<static> withRemoved()
 *
 * @mixin \Eloquent
 */
#[Table('shipped_instructions')]
#[ReloadSignal(ShippedInstructionChanged::class)]
final class ShippedInstruction extends RootModel implements ShippedRecord
{
    use ComesShipped;

    /**
     * The one part of a shipped instruction.
     */
    public const string TEXT_PART = 'text';

    // ----------[ Constructors ]----------

    /**
     * The record of a shipped piece.
     */
    public static function createShipped(Instruction $piece): self
    {
        $instruction = new self();

        $instruction->name = $piece->label();
        $instruction->body = $piece->text;

        $instruction->takeShipped(self::versionOf($piece));
        $instruction->save();
        $instruction->raise(new ShippedInstructionChanged($instruction->id));

        return $instruction;
    }

    /**
     * The piece as this version ships it.
     */
    public static function versionOf(Instruction $piece): ShippedVersion
    {
        return new ShippedVersion($piece->key, [self::TEXT_PART => $piece->text]);
    }

    // ----------[ Mutations ]----------

    /**
     * Takes over what this version ships where nobody changed it.
     */
    public function updateShipped(Instruction $piece): void
    {
        $version = self::versionOf($piece);

        if (! $this->isBehindShipped($version)) {
            return;
        }

        $this->takeShipped($version);

        $this->keepChange();
    }

    /**
     * Writes the user's text over the shipped one.
     */
    public function write(Actor $actor, UpdateShippedInstructionData $data): void
    {
        $this->assertUserChanges($actor);

        $this->rememberShipped();

        $heading = (string) strtok(ltrim($this->body), "\n");

        $this->fillFromData($data);

        $isTitled = str_starts_with($heading, Instruction::TITLE);

        // The page shows the title line apart from the text, so a text written under it gets it back.
        if ($isTitled && strtok(ltrim($this->body), "\n") !== $heading) {
            $this->body = "{$heading}\n\n{$this->body}";
        }

        $this->keepChange();
    }

    /**
     * Gives the piece the shipped text again, keeping the user's to take back.
     *
     * @param  Actor  $actor
     * @param  Instruction  $piece
     * @param  ShippedPartsData  $given
     * @return void
     */
    public function resetShipped(Actor $actor, Instruction $piece, ShippedPartsData $given): void
    {
        $this->assertUserChanges($actor);

        $this->resetToShipped(self::versionOf($piece), $given->parts);

        $this->keepChange();
    }

    /**
     * Gives the text the last reset replaced again.
     */
    public function takeBackReset(Actor $actor): void
    {
        $this->assertUserChanges($actor);

        $this->takeBackReplaced();

        $this->keepChange();
    }

    /**
     * Keeps the user's text over the version the journal ships now.
     *
     * @param  Actor  $actor
     * @param  ShippedPartsData  $data
     * @return void
     */
    public function keepOwnText(Actor $actor, ShippedPartsData $data): void
    {
        $this->assertUserChanges($actor);

        $this->keepOwnParts($data->parts);

        $this->keepChange();
    }

    /**
     * Takes away the record of a piece the journal no longer ships, unless a user changed it, whose words are kept.
     */
    public function removeShipped(): void
    {
        if ($this->staysWhenUnshipped()) {
            return;
        }

        $this->delete();

        $this->raise(new ShippedInstructionChanged($this->id));
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shippedPartValues(): array
    {
        return [self::TEXT_PART => $this->body];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function setShippedPart(ShippedPartValueData $given): void
    {
        $this->body = $given->value;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ShippedInstructionResource
    {
        return ShippedInstructionResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Saves a change and says so.
     */
    private function keepChange(): void
    {
        $this->save();

        $this->raise(new ShippedInstructionChanged($this->id));
    }
}
