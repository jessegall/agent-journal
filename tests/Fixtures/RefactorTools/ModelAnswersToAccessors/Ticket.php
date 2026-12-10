<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ModelAnswersToAccessors;

use Illuminate\Database\Eloquent\Model;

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

    // ----------[ Transformers ]----------

    public function heading(): string
    {
        return "Ticket {$this->title}";
    }
}
