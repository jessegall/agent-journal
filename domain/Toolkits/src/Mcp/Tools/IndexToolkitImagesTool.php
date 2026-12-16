<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Mcp\JournalTool;
use Domain\Toolkits\Catalog\CatalogEntrySource;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Dto\NamedImage;
use Domain\Toolkits\Images\ProfileImageReader;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('toolkits.mcp.tools.images.description')]
final class IndexToolkitImagesTool extends JournalTool
{
    protected string $name = 'toolkit_images_index';

    /**
     * Gives the commands every image has, then the image of every profile: its toolkits, the commands they add and where
     * its build is.
     */
    public function handle(ProfileImageReader $images, CatalogEntrySource $catalog): Response
    {
        return Response::json([
            'baseCommands' => $catalog->baseCommands(),
            'items' => array_map(self::itemOf(...), $images->all()),
        ]);
    }

    /**
     * One image as the agent reads it.
     *
     * @return array<string, mixed>
     */
    private static function itemOf(NamedImage $named): array
    {
        return [
            'profile' => $named->profileNumber,
            'name' => $named->name,
            'version' => $named->version,
            'toolkits' => array_map(self::pinOf(...), $named->image->stack),
            'commands' => $named->image->commands(),
            'state' => $named->image->status()->value,
        ];
    }

    /**
     * The toolkit by its key and the version the image has, as a Save names it.
     */
    private static function pinOf(FrozenEntryData $toolkit): string
    {
        return $toolkit->reference->pin();
    }
}
