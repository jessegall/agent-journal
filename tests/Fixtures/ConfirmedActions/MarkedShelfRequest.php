<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConfirmedActions;

use App\Engine\Bus\Attributes\PasswordRequired;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
#[PasswordRequired('core.frontend.words.cancel')]
class MarkedShelfRequest extends ShelfRequest {}
