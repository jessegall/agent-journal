<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Contracts;

use App\Engine\Shell\Classifying\Dtos\LineClassification;
use App\Engine\Shell\Parsing\Dtos\ShellLine;

/**
 * Says what a shell line does, segment by segment. One classifier is bound at a time, so another can take its place.
 */
interface CommandClassifier
{
    /**
     * What the line does.
     */
    public function classify(ShellLine $line): LineClassification;
}
