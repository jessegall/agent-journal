<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Contracts\DashboardLocation;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Resources\ProjectPluginResource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page beside the open one: the project itself, or the dashboard of a plugin.
 */
#[TypeScript]
final class DashboardTabData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $href,
        public readonly bool $isOpen,
    ) {}

    /**
     * A tab for the dashboard of each choice at this location, with the open one marked.
     *
     * @param  list<ProjectPlugin>  $choices
     * @param  DashboardLocation  $location
     * @param  Option<ProjectPluginResource>  $open
     * @return list<self>
     */
    public static function listOf(array $choices, DashboardLocation $location, Option $open = new None()): array
    {
        $openId = $open->map(static fn (ProjectPluginResource $choice): string => $choice->id);

        return array_map(self::ofChoice(?, $location, $openId), $choices);
    }

    /**
     * The tab for the dashboard of one choice.
     *
     * @param  ProjectPlugin  $choice
     * @param  DashboardLocation  $location
     * @param  Option<string>  $openId
     * @return self
     */
    private static function ofChoice(
        ProjectPlugin $choice,
        DashboardLocation $location,
        Option $openId = new None(),
    ): self {
        $name = PluginManifest::nameIn($choice->release->manifest);
        $isOpen = $openId->select($choice->id)->isDefined();

        return new self($name, $location->addressOf($choice->asResource()), $isOpen);
    }
}
