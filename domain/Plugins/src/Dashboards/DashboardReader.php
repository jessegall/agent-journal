<?php

declare(strict_types=1);

namespace Domain\Plugins\Dashboards;

use App\Engine\Options\Option;
use Domain\Plugins\Exceptions\DashboardRefused;
use Domain\Plugins\Support\PackagePath;

/**
 * Reads the JSON a plugin prints for its dashboard. A value of another shape is refused with where it stands, so what
 * is kept can always be shown.
 */
final readonly class DashboardReader
{
    private const int BYTES_LIMIT = 1024 * 1024;

    /**
     * The newest version of the format this journal reads.
     */
    private const int VERSION = 1;

    private const int PAGES_LIMIT = 500;

    private const int PAGE_KEY_LIMIT = 200;

    /**
     * The most numbers a dashboard keeps over time.
     */
    private const int KEPT_LIMIT = 20;

    public function __construct(private BlockReader $blocks) {}

    /**
     * The dashboard in the JSON.
     *
     * @param  string  $json
     * @param  array<string, list<string>>  $tools  the fields of each tool of the plugin, by its id
     * @return Dashboard
     *
     * @throws DashboardRefused
     */
    public function read(string $json, array $tools = []): Dashboard
    {
        if (strlen($json) > self::BYTES_LIMIT) {
            throw DashboardRefused::tooLarge(strlen($json), self::BYTES_LIMIT);
        }

        $declared = json_decode($json, true);

        if (! is_array($declared)) {
            throw DashboardRefused::notJson();
        }

        $pages = is_array($declared['pages'] ?? null) ? $declared['pages'] : [];
        $keys = array_map(strval(...), array_keys($pages));
        $position = DashboardPosition::start($keys, $tools);

        self::assertVersion($declared['version'] ?? null, $position->at('version'));
        self::shape()->assertFits($declared, $position);
        self::assertPageKeys($keys, $position->at('pages'));

        $read = [];

        foreach ($keys as $key) {
            $read[] = $this->pageOf($key, $pages[$key], $position->at('pages')->at($key));
        }

        if ($read === []) {
            throw DashboardRefused::wrongAt($position->at('pages'));
        }

        return new Dashboard($declared['start'], $read, $declared['keep'] ?? []);
    }

    /**
     * One page with its blocks.
     */
    private function pageOf(string $key, mixed $declared, DashboardPosition $position): DashboardPage
    {
        $shape = new BlockShape([
            'title' => BlockField::text(BlockShape::LABEL_LIMIT),
            'parent' => BlockField::page()->optional(),
            'blocks' => BlockField::anything(),
        ]);

        $shape->assertFits($declared, $position);

        $blocks = $this->blocks->read($declared['blocks'], $position->at('blocks'));
        $parent = Option::fromValue($declared['parent'] ?? null);

        return new DashboardPage($key, $declared['title'], $blocks, $parent);
    }

    /**
     * What stands beside the pages of a dashboard.
     */
    private static function shape(): BlockShape
    {
        return new BlockShape([
            'version' => BlockField::anything(),
            'start' => BlockField::page(),
            'keep' => BlockField::numbersByName(self::KEPT_LIMIT)->optional(),
            'pages' => BlockField::anything(),
        ]);
    }

    /**
     * Refuses a version this journal does not read.
     */
    private static function assertVersion(mixed $version, DashboardPosition $position): void
    {
        if (is_int($version) && $version > self::VERSION) {
            throw DashboardRefused::newer();
        }

        if ($version !== self::VERSION) {
            throw DashboardRefused::wrongAt($position);
        }
    }

    /**
     * Refuses too many pages, and a page with a key that cannot stand in an address.
     *
     * @param  list<string>  $keys
     * @param  DashboardPosition  $position
     */
    private static function assertPageKeys(array $keys, DashboardPosition $position): void
    {
        if (count($keys) > self::PAGES_LIMIT) {
            throw DashboardRefused::tooManyAt($position, count($keys), self::PAGES_LIMIT);
        }

        foreach ($keys as $key) {
            if (strlen($key) > self::PAGE_KEY_LIMIT || ! PackagePath::isSafe($key)) {
                throw DashboardRefused::wrongAt($position->at($key));
            }
        }
    }
}
