<?php

declare(strict_types=1);

namespace App\Engine\States\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What an agent reads for each reason its line may not run. A reason without a text refuses nothing.
 */
final class LineRefusalsData extends JournalData
{
    /**
     * @param  Option<string>  $waits  for a line that waits longer than a line may
     * @param  Option<string>  $belongsInProcess  for a line with a test, a check or a build
     * @param  Option<string>  $endsPrograms  for a line that ends programs nobody named one by one
     * @param  Option<string>  $readsEnvironment  for a line that prints the environment of a program
     */
    public function __construct(
        public readonly Option $waits = new None(),
        public readonly Option $belongsInProcess = new None(),
        public readonly Option $endsPrograms = new None(),
        public readonly Option $readsEnvironment = new None(),
    ) {}
}
