<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

/**
 * A command only the journal itself dispatches by its class; no page or tool can run it by its name.
 */
interface InternalCommand {}
