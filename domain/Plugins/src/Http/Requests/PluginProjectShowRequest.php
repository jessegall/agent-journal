<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use App\Engine\Options\Option;
use Domain\Plugins\Enums\FolderList;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class PluginProjectShowRequest extends ProjectPluginRequest
{
    /**
     * The list of folders that is open.
     */
    public function folderList(): FolderList
    {
        return $this->enum('offers', FolderList::class, FolderList::LeftOut);
    }

    /**
     * What is typed in the open list, without space around it; none when nothing is.
     *
     * @return Option<string>
     */
    public function words(): Option
    {
        return Option::fromValue($this->string('words')->trim()->substr(0, 255)->toString());
    }
}
