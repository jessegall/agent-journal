<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MoveClasses\Lockers\Contracts;

use Illuminate\Container\Attributes\Bind;
use Tests\Fixtures\RefactorTools\MoveClasses\Lockers\LockersApi;

/**
 * The lockers as others open them.
 */
#[Bind(LockersApi::class)]
interface Lockers {}
