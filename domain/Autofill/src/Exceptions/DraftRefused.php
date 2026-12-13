<?php

declare(strict_types=1);

namespace Domain\Autofill\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A draft that cannot be made: a sentence with nothing to draft from.
 */
final class DraftRefused extends DomainRefusal {}
