<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

/**
 * A refactor tool whose steps and files stand alone: a step or a file that fails is reported and skipped while the
 * rest goes on. A tool without it is all or nothing: one failure stops it and nothing is written.
 */
interface FailureSkipper {}
