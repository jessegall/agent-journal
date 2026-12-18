<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\RootModel;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

/**
 * A root of the engine's test domain.
 *
 * @property string $id
 * @property string $label
 */
#[Table('engine_boxes')]
final class Box extends RootModel
{

    // ----------[ Constructors ]----------

    /**
     * @param  string  $label
     * @return self
     */
    public static function create(string $label): self
    {
        $box = new self();

        $box->label = $label;

        $box->save();

        $box->raise(new BoxStocked($box->id, $box->label));

        return $box;
    }

    // ----------[ Mutations ]----------

    /**
     * @param  LabelBoxData  $data
     * @return void
     */
    public function updateWith(LabelBoxData $data): void
    {
        $this->setFrom($data);
        $this->save();
        $this->raise(new BoxStocked($this->id));
    }

    /**
     * Sets the values of the Data without saving them.
     */
    public function setFrom(LabelBoxData $data, Closure ...$change): void
    {
        $this->fillFromData($data, ...$change);
    }

    /**
     * Sets only the label of the Data, without saving it.
     */
    public function setLabelFrom(LabelBoxData $data): void
    {
        $this->fillColumnsFrom($data, 'label');
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<Book, $this>
     */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): BoxResource
    {
        return BoxResource::from(['id' => $this->id, 'label' => $this->label]);
    }
}
