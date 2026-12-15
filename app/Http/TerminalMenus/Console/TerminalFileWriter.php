<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Console;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Reflection\Reflector;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Contracts\PregeneratedFile;
use App\Http\TerminalMenus\Contracts\PregeneratedFileProvider;
use App\Http\TerminalMenus\Exceptions\MenuNotPregenerated;
use App\Http\TerminalMenus\Files\TerminalTextsFile;
use App\Http\TerminalMenus\Offline\ChooseServerMenu;
use App\Http\TerminalMenus\Offline\ExistingInstallMenu;
use App\Http\TerminalMenus\Offline\FolderInUseMenu;
use App\Http\TerminalMenus\Offline\FolderNotConnectedMenu;
use App\Http\TerminalMenus\Offline\InstallDetailsMenu;
use App\Http\TerminalMenus\Offline\InstallDockerMenu;
use App\Http\TerminalMenus\Offline\InstallFailureMenu;
use App\Http\TerminalMenus\Offline\InstallGuideMenu;
use App\Http\TerminalMenus\Offline\InstallLocationMenu;
use App\Http\TerminalMenus\Offline\InstallMenu;
use App\Http\TerminalMenus\Offline\InstallPermissionMenu;
use App\Http\TerminalMenus\Offline\InstallProgressMenu;
use App\Http\TerminalMenus\Offline\InstallReadyMenu;
use App\Http\TerminalMenus\Offline\InstallRequirementsMenu;
use App\Http\TerminalMenus\Offline\InstallReviewMenu;
use App\Http\TerminalMenus\Offline\JournalOfflineMenu;
use App\Http\TerminalMenus\Offline\ReplaceInstallMenu;
use App\Http\TerminalMenus\Offline\StartDockerMenu;
use App\Http\TerminalMenus\Offline\WaitForDockerMenu;
use App\Http\TerminalMenus\TerminalMenu;
use Illuminate\Console\Command;
use Illuminate\Contracts\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Override;
use Symfony\Component\Console\Input\InputOption;

/**
 * Writes the files made ahead of time, the screens a terminal needs before a journal exists and the files the domains
 * give, or with --check lists the files that differ from what they should hold.
 */
final class TerminalFileWriter extends Command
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
        FolderInUseMenu::class,
        ExistingInstallMenu::class,
        ReplaceInstallMenu::class,
        InstallReviewMenu::class,
        InstallProgressMenu::class,
        InstallDockerMenu::class,
        InstallPermissionMenu::class,
        InstallGuideMenu::class,
        StartDockerMenu::class,
        WaitForDockerMenu::class,
        InstallFailureMenu::class,
        InstallDetailsMenu::class,
        InstallReadyMenu::class,
        JournalOfflineMenu::class,
        ChooseServerMenu::class,
        FolderNotConnectedMenu::class,
    ];

    /**
     * The other files written ahead of time, such as the texts the scripts print.
     *
     * @var list<class-string<PregeneratedFile>>
     */
    private const array FILES = [
        TerminalTextsFile::class,
    ];

    /**
     * {@inheritDoc}
     */
    protected $name = 'terminal:files';

    /**
     * Names the command's options with their texts.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.terminal_menus.console.terminal_file_writer.description'));

        $this->addOption('check', null, InputOption::VALUE_NONE, __('core.terminal_menus.console.terminal_file_writer.check'));
        $this->addOption('paths', null, InputOption::VALUE_NONE, __('core.terminal_menus.console.terminal_file_writer.paths'));
    }

    /**
     * Writes or checks every file, or prints their paths; a check that finds a difference ends with 1.
     */
    public function handle(Filesystem $files, DomainRegistry $domains, Container $container): int
    {
        $contents = $this->contentsByPath($domains, $container);

        if ($this->option('paths')) {
            return $this->printPaths($contents);
        }

        if ($this->option('check')) {
            return $this->reportDiffering($files, $contents);
        }

        $this->writeAll($files, $contents);

        // A domain's file may list the files just written, such as the screens the client installs: it is made again.
        $contents = $this->contentsByPath($domains, $container);

        return $this->writeAll($files, $contents);
    }

    /**
     * Every file written ahead of time, the screens and those the domains give: its path and its text.
     *
     * @param  DomainRegistry  $domains
     * @param  Container  $container
     * @return array<string, string>
     */
    private function contentsByPath(DomainRegistry $domains, Container $container): array
    {
        $contents = [];

        foreach (self::MENUS as $menu) {
            $contents[self::pathOf($menu)] = self::jsonOf($menu);
        }

        foreach (self::FILES as $class) {
            $file = $container->make($class);

            $contents[$file->path()] = $file->contents();
        }

        foreach ($domains->providing(PregeneratedFileProvider::class) as $domain) {
            foreach ($domain->pregeneratedFiles() as $class) {
                $file = $container->make($class);

                $contents[$file->path()] = $file->contents();
            }
        }

        return $contents;
    }

    /**
     * Prints the path of every file.
     *
     * @param  array<string, string>  $contents
     * @return int
     */
    private function printPaths(array $contents): int
    {
        foreach (array_keys($contents) as $path) {
            $this->line($path);
        }

        return self::SUCCESS;
    }

    /**
     * Names each file that differs from what it should hold; any difference ends with 1.
     *
     * @param  Filesystem  $files
     * @param  array<string, string>  $contents
     * @return int
     */
    private function reportDiffering(Filesystem $files, array $contents): int
    {
        $differing = [];

        foreach ($contents as $path => $text) {
            if (self::isCurrent($files, $path, $text)) {
                continue;
            }

            $differing[] = $path;
        }

        foreach ($differing as $path) {
            $this->error(__('core.terminal_menus.console.terminal_file_writer.differs', ['path' => $path]));
        }

        if ($differing === []) {
            return self::SUCCESS;
        }

        return self::FAILURE;
    }

    /**
     * Writes every file.
     *
     * @param  Filesystem  $files
     * @param  array<string, string>  $contents
     * @return int
     */
    private function writeAll(Filesystem $files, array $contents): int
    {
        foreach ($contents as $path => $text) {
            $absolute = base_path($path);

            $files->ensureDirectoryExists(dirname($absolute));

            $files->put($absolute, $text);
        }

        return self::SUCCESS;
    }

    /**
     * Whether the file holds exactly the given text.
     */
    private static function isCurrent(Filesystem $files, string $path, string $text): bool
    {
        $absolute = base_path($path);

        return $files->exists($absolute) && $files->get($absolute) === $text;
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
