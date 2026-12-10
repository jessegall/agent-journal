<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ModelAnswersToAccessors;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Deprecated\Models\Support\Accessor;

/**
 * A model with a text answer that belongs in an accessor and a question that stays a method.
 *
 * @property string $title
 * @property string $state
 */
final class Ticket extends Model
{
    // ----------[ Predicates ]----------

    public function isDone(): bool
    {
        return $this->state === 'done';
    }

    /**
     * @return Attribute<string, never>
     */
    protected function heading(): Attribute
    {
        return Accessor::get(fn () => "Ticket {$this->title}");
    }
}
