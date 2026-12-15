<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A domain the journal cannot run without: it is always on, and nothing switches it off.
 */
interface CoreDomain extends Domain {}
