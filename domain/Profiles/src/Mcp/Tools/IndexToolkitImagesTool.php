<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Mcp\JournalTool;
use Domain\Profiles\Dto\NamedImage;
use Domain\Profiles\Images\ProfileImageReader;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\ToolkitsApi;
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
    public function handle(ProfileImageReader $images, ToolkitsApi $toolkits): Response
    {
        return Response::json([
            'baseCommands' => $toolkits->baseCommands(),
            'items' => array_map(self::itemOf(...), $images->all()),
        ]);
    }

    /**
     * One image as the agent reads it.
     *
     * @param  NamedImage  $named
     * @return array<string, mixed>
     */
    private static function itemOf(NamedImage $named): array
    {
        $item = [
            'profile' => $named->profileNumber,
            'name' => $named->name,
            'version' => $named->version,
            'toolkits' => array_map(self::pinOf(...), $named->image->stack),
            'commands' => $named->image->commands(),
            'state' => $named->image->status()->value,
        ];

        foreach ($named->image->buildId() as $buildId) {
            $item['build'] = $buildId;
        }

        return $item;
    }

    /**
     * The toolkit by its key and the version the image has, as a Save names it.
     */
    private static function pinOf(FrozenEntryData $toolkit): string
    {
        return $toolkit->reference->pin();
    }
}
