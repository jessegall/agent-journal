<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

use App\Contracts\Events\Listener;

/**
 * A required transaction listener that answers with parts, driven inside the unit draining its fact.
 */
interface TransactionAnswerListener extends Listener {}
