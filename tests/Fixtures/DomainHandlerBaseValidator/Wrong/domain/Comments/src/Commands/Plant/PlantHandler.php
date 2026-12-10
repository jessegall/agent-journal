<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainHandlerBaseValidator\Wrong;

use Domain\Comments\Commands\Support\CommentCommandHandler;

/**
 * A handler that extends its base but is neither final nor readonly.
 */
class PlantHandler extends CommentCommandHandler {}
