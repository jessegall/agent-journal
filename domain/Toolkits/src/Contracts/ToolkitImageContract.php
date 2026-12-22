<?php

declare(strict_types=1);

namespace Domain\Toolkits\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use Domain\Toolkits\Enums\ImageStatus;

/**
 * An image as other domains get it: its name and where its build stands.
 */
interface ToolkitImageContract extends ApiRecord
{
    /**
     * The name it goes by.
     */
    public string $name { get; }

    /**
     * Where its build stands.
     */
    public ImageStatus $status { get; }
}
