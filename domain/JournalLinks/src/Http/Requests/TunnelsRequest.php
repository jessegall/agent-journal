<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * An owner of the journal looks at its public address.
 */
#[Scoped]
final class TunnelsRequest extends JournalTunnelRequest {}
