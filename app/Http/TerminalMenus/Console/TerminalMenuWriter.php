<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Console;

use App\Engine\Reflection\Reflector;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Exceptions\MenuNotPregenerated;
use App\Http\TerminalMenus\Offline\InstallDockerMenu;
use App\Http\TerminalMenus\Offline\InstallFailureMenu;
use App\Http\TerminalMenus\Offline\InstallGuideMenu;
use App\Http\TerminalMenus\Offline\InstallLocationMenu;
use App\Http\TerminalMenus\Offline\InstallMenu;
use App\Http\TerminalMenus\Offline\InstallPermissionMenu;
use App\Http\TerminalMenus\Offline\InstallProgressMenu;
use App\Http\TerminalMenus\Offline\InstallReadyMenu;
use App\Http\TerminalMenus\Offline\InstallRequirementsMenu;
use App\Http\TerminalMenus\Offline\StartDockerMenu;
use App\Http\TerminalMenus\Offline\WaitForDockerMenu;
use App\Http\TerminalMenus\TerminalMenu;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Override;
use Symfony\Component\Console\Input\InputOption;

/**
 * Writes each screen a terminal needs before a journal exists to its JSON file, or with --check lists the files that
 * differ from what their screen gives.
 */
final class TerminalMenuWriter extends Command
{
    /**
     * The screens written ahead of time.
     *
     * @var list<class-string<TerminalMenu>>
     */
    private const array MENUS = [
        InstallMenu::class,
        InstallRequirementsMenu::class,
        InstallLocationMenu::class,
        InstallProgressMenu::class,
        InstallDockerMenu::class,
        InstallPermissionMenu::class,
        InstallGuideMenu::class,
        StartDockerMenu::class,
        WaitForDockerMenu::class,
        InstallFailureMenu::class,
        InstallReadyMenu::class,
    ];

    /**
     * {@inheritDoc}
     */
    protected $name = 'terminal:menus';

    /**
     * Names the command's options with their texts.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.terminal_menus.console.terminal_menu_writer.description'));

        $this->addOption('check', null, InputOption::VALUE_NONE, __('core.terminal_menus.console.terminal_menu_writer.check'));
        $this->addOption('paths', null, InputOption::VALUE_NONE, __('core.terminal_menus.console.terminal_menu_writer.paths'));
    }

    /**
     * Writes or checks every screen, or prints their paths; a check that finds a difference ends with 1.
     */
    public function handle(Filesystem $files): int
    {
        if ($this->option('paths')) {
            return $this->printPaths();
        }

        if ($this->option('check')) {
            return $this->reportDiffering($files);
        }

        return $this->writeAll($files);
    }

    /**
     * Prints the path of every screen's file.
     */
    private function printPaths(): int
    {
        foreach (self::MENUS as $menu) {
            $this->line(self::pathOf($menu));
        }

        return self::SUCCESS;
    }

    /**
     * Names each file that differs from its screen; any difference ends with 1.
     */
    private function reportDiffering(Filesystem $files): int
    {
        $differing = [];

        foreach (self::MENUS as $menu) {
            if (self::isCurrent($files, $menu)) {
                continue;
            }

            $differing[] = $menu;
        }

        foreach ($differing as $menu) {
            $this->error(__('core.terminal_menus.console.terminal_menu_writer.differs', ['path' => self::pathOf($menu)]));
        }

        if ($differing === []) {
            return self::SUCCESS;
        }

        return self::FAILURE;
    }

    /**
     * Writes each screen whose file differs from it.
     */
    private function writeAll(Filesystem $files): int
    {
        foreach (self::MENUS as $menu) {
            $path = base_path(self::pathOf($menu));

            $files->ensureDirectoryExists(dirname($path));

            $files->put($path, self::jsonOf($menu));
        }

        return self::SUCCESS;
    }

    /**
     * Whether the screen's file holds exactly what the screen gives.
     *
     * @param  Filesystem  $files
     * @param  class-string<TerminalMenu>  $menu
     * @return bool
     */
    private static function isCurrent(Filesystem $files, string $menu): bool
    {
        $path = base_path(self::pathOf($menu));

        return $files->exists($path) && $files->get($path) === self::jsonOf($menu);
    }

    /**
     * The path the screen is written to.
     *
     * @param  class-string<TerminalMenu>  $menu
     * @return string
     */
    private static function pathOf(string $menu): string
    {
        foreach (Reflector::of($menu)->findAttribute(Pregenerated::class) as $pregenerated) {
            return $pregenerated->path;
        }

        throw MenuNotPregenerated::withoutPath($menu);
    }

    /**
     * The screen's JSON, the same bytes on every run: it is made without anything from outside.
     *
     * @param  class-string<TerminalMenu>  $menu
     * @return string
     */
    private static function jsonOf(string $menu): string
    {
        $screen = new $menu()->toMenuResponse()->toArray();

        return json_encode($screen, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
    }
}
