<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;
use Domain\Chat\Data\ChatFolderData;
use Domain\Core\Agents\Dto\InLinkedFolder;

/**
 * Offers the folders on machines of the user where a new chat can start.
 */
interface ChatFolderSource
{
    /**
     * The folders of the viewer, those used last first.
     *
     * @return list<ChatFolderData>
     */
    public function folders(): array;

    /**
     * The place of the folder with the id; none when the viewer has no such folder.
     *
     * @param  string  $id
     * @return Option<InLinkedFolder>
     */
    public function placeOf(string $id): Option;
}
