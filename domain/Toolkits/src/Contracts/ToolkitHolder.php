<?php

declare(strict_types=1);

namespace Domain\Toolkits\Contracts;

use Domain\Toolkits\Dto\ToolkitImage;

/**
 * A record of another domain with an image of chosen toolkits, such as a profile's.
 */
interface ToolkitHolder
{
    /**
     * The id of the record.
     */
    public function recordId(): string;

    /**
     * The name of the record.
     */
    public function name(): string;

    /**
     * The address of the record's image.
     */
    public function href(): string;

    /**
     * The record's image as it is now.
     */
    public function image(): ToolkitImage;
}
