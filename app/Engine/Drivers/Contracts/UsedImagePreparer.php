<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

/**
 * A domain's images that agents in use start on, made before an install or update switches over.
 */
interface UsedImagePreparer
{
    /**
     * The names of the images in use that would still have to be made.
     *
     * @return list<string>
     */
    public function missingImages(): array;

    /**
     * Makes each of them; one that cannot be made is noted and stops nothing.
     */
    public function prepareImages(): void;
}
