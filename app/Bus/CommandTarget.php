<?php

declare(strict_types=1);

namespace App\Bus;

/**
 * The base of every target, such as ProjectTarget: a command implements the target of each record it acts on.
 */
interface CommandTarget extends CommandEntity {}
