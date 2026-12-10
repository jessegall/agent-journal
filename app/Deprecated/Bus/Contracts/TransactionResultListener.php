<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

use App\Deprecated\Bus\Contracts\Events\Listener;

/**
 * A required transaction listener that answers with parts, driven inside the unit taking its fact.
 *
 * @deprecated
 */
interface TransactionResultListener extends Listener {}
