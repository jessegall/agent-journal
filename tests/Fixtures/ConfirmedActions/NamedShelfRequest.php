<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConfirmedActions;

use App\Http\Contracts\RequiresPassword;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class NamedShelfRequest extends ShelfRequest implements RequiresPassword
{
    public function confirmedAction(): string
    {
        return "Clear {$this->string('shelf')}";
    }
}
