<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the owner changed where the tests of a project run.
 */
final readonly class ProjectTestsChoiceChanged extends ProjectUpdated {}
