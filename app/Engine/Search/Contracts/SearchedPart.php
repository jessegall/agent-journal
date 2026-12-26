<?php

declare(strict_types=1);

namespace App\Engine\Search\Contracts;

use App\Engine\Search\Dto\SearchPart;

/**
 * A part of a record that a search shows by itself, such as a message of a chat.
 */
interface SearchedPart
{
    /**
     * Which part it is, who wrote it and when.
     */
    public function searchPart(): SearchPart;
}
