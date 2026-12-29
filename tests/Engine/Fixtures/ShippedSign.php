<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\ComesShipped;
use App\Engine\Domains\Contracts\ShippedRecord;
use App\Engine\Domains\Data\ShippedPartValueData;
use App\Engine\Domains\Dto\ShippedVersion;
use App\Engine\Domains\RootModel;
use App\Engine\Domains\ShippedText;
use Illuminate\Database\Eloquent\Attributes\Table;
use Override;

/**
 * A made-up record the journal ships: a sign with words, a light and the days it shows.
 *
 * @property string $id
 * @property string $name
 * @property string $words
 * @property bool $is_lit
 * @property array<string, bool> $days
 */
#[Table('engine_signs')]
final class ShippedSign extends RootModel implements ShippedRecord
{
    use ComesShipped;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_lit' => 'boolean',
            'days' => 'array',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new sign as the version ships it.
     */
    public static function createShipped(ShippedVersion $version): self
    {
        $sign = new self();

        $sign->name = 'Sign';
        $sign->words = '';
        $sign->is_lit = false;
        $sign->days = [];

        $sign->takeShipped($version);
        $sign->save();

        return $sign;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes over the version and saves what changed.
     */
    public function takeUpdate(ShippedVersion $version): void
    {
        $this->takeShipped($version);
        $this->save();
    }

    /**
     * Writes the words as the actor does.
     */
    public function write(Actor $actor, string $words): void
    {
        $this->assertUserChanges($actor);
        $this->rememberShipped();

        $this->words = $words;

        $this->save();
    }

    /**
     * Deletes it as a user does.
     */
    public function remove(): void
    {
        $this->markRemoved();
    }

    /**
     * Puts it back.
     */
    public function bringBack(Actor $actor): void
    {
        $this->clearRemoval($actor);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shippedPartValues(): array
    {
        return [
            'words' => ShippedText::of($this->words),
            'is_lit' => ShippedText::of($this->is_lit),
            'days' => ShippedText::of($this->days),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function setShippedPart(ShippedPartValueData $given): void
    {
        $value = $given->value;

        match ($given->part) {
            'words' => $this->words = $value,
            'is_lit' => $this->is_lit = $value === ShippedText::of(true),
            'days' => $this->days = json_decode($value, true),
        };
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): BoxResource
    {
        return BoxResource::from([
            'id' => $this->id,
            'label' => $this->name,
        ]);
    }
}
