<?php

declare(strict_types=1);

namespace App\Bus;

/**
 * The base of every target, such as ProjectTarget: a command implements the target of each record it acts on. A target
 * names its model in MODEL, and its trait reads the record in a method named read and the target's name, such as
 * readProjectTarget().
 */
interface CommandTarget extends CommandEntity {}
