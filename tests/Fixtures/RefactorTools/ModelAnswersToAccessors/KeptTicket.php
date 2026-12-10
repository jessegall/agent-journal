<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ModelAnswersToAccessors;

use Illuminate\Database\Eloquent\Model;

/**
 * A model whose text answer is named in the kept list, so it stays a method.
 *
 * @property string $title
 */
final class KeptTicket extends Model
{
    // ----------[ Transformers ]----------

    public function heading(): string
    {
        return "Ticket {$this->title}";
    }
}
