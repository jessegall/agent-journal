<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\ChildModel;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * A child of the engine's test domain, under its box.
 *
 * @property string $id
 * @property string $box_id
 * @property string $title
 */
#[Table('engine_books')]
final class Book extends ChildModel
{

    // ----------[ Constructors ]----------

    /**
     * @param  Box  $box
     * @param  string  $title
     * @return self
     */
    public static function create(Box $box, string $title): self
    {
        $book = new self();

        $book->box_id = $box->id;
        $book->title = $title;

        $book->save();

        return $book;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Box, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Box::class, 'box_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): BoxResource
    {
        return BoxResource::from([
            'id' => $this->id,
            'label' => $this->title,
        ]);
    }
}
