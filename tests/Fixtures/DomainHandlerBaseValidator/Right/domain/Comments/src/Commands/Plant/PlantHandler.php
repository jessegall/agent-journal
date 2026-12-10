<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainHandlerBaseValidator\Right;

use Domain\Comments\Commands\Support\CommentCommandHandler;

/**
 * A handler that is final readonly and extends its domain's base directly.
 */
final readonly class PlantHandler extends CommentCommandHandler {}
