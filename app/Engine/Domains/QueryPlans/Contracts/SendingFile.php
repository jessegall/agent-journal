<?php

declare(strict_types=1);

namespace App\Engine\Domains\QueryPlans\Contracts;

use App\Engine\Domains\QueryPlans\SendingFileReader;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Bind;

/**
 * Names the file of the journal's own code that sent the query that runs now.
 */
#[Bind(SendingFileReader::class)]
interface SendingFile
{
    /**
     * The path of the file; none when a library asked by itself.
     *
     * @return Option<string>
     */
    public function current(): Option;
}
