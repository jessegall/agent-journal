<?php

declare(strict_types=1);

namespace App\Engine\Data;

use Spatie\LaravelData\Resource;

/**
 * The base of every Resource of the journal: the Data that stands for a model, made by the model alone.
 */
abstract class JournalResource extends Resource {}
