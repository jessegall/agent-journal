<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Console;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Reflection\Reflector;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Contracts\PregeneratedFile;
use App\Http\TerminalMenus\Contracts\PregeneratedFileProvider;
use App\Http\TerminalMenus\Exceptions\MenuNotPregenerated;
use App\Http\TerminalMenus\Files\LoginFilesFile;
use App\Http\TerminalMenus\Files\PrivateFilesFile;
use App\Http\TerminalMenus\Files\SkipFlagsFile;
use App\Http\TerminalMenus\Files\TerminalTextsFile;
use App\Http\TerminalMenus\Offline\ChooseServerMenu;
use App\Http\TerminalMenus\Offline\ConfirmGetMenu;
use App\Http\TerminalMenus\Offline\ConfirmSendMenu;
use App\Http\TerminalMenus\Offline\DisconnectedMenu;
use App\Http\TerminalMenus\Offline\DockerAccessMenu;
use App\Http\TerminalMenus\Offline\ExistingInstallMenu;
use App\Http\TerminalMenus\Offline\FailureMenu;
use App\Http\TerminalMenus\Offline\FolderInUseMenu;
use App\Http\TerminalMenus\Offline\FolderNotConnectedMenu;
use App\Http\TerminalMenus\Offline\InstallDockerMenu;
use App\Http\TerminalMenus\Offline\InstallDomainMenu;
use App\Http\TerminalMenus\Offline\InstallFailureMenu;
use App\Http\TerminalMenus\Offline\InstallGuideMenu;
use App\Http\TerminalMenus\Offline\InstallLocationMenu;
use App\Http\TerminalMenus\Offline\InstallMenu;
use App\Http\TerminalMenus\Offline\InstallPermissionMenu;
use App\Http\TerminalMenus\Offline\InstallProgressMenu;
use App\Http\TerminalMenus\Offline\InstallReachMenu;
use App\Http\TerminalMenus\Offline\InstallReadyMenu;
use App\Http\TerminalMenus\Offline\InstallRequirementsMenu;
use App\Http\TerminalMenus\Offline\InstallReviewMenu;
use App\Http\TerminalMenus\Offline\InstallSharingMenu;
use App\Http\TerminalMenus\Offline\InstallWhereMenu;
use App\Http\TerminalMenus\Offline\JournalOfflineMenu;
use App\Http\TerminalMenus\Offline\LeftoverLoginsMenu;
use App\Http\TerminalMenus\Offline\LinkConfirmMenu;
use App\Http\TerminalMenus\Offline\OpenPageMenu;
use App\Http\TerminalMenus\Offline\ReplaceInstallMenu;
use App\Http\TerminalMenus\Offline\RunningConversationsMenu;
use App\Http\TerminalMenus\Offline\StartDockerMenu;
use App\Http\TerminalMenus\Offline\StartOverMenu;
use App\Http\TerminalMenus\Offline\SwitchKeyMenu;
use App\Http\TerminalMenus\Offline\TransferComparingMenu;
use App\Http\TerminalMenus\Offline\TransferMovingMenu;
use App\Http\TerminalMenus\Offline\UnfinishedInstallMenu;
use App\Http\TerminalMenus\Offline\WaitForDockerMenu;
use App\Http\TerminalMenus\Offline\WaitingForOwnerMenu;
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
        InstallWhereMenu::class,
        InstallReachMenu::class,
        InstallDomainMenu::class,
        InstallSharingMenu::class,
        InstallLocationMenu::class,
        FolderInUseMenu::class,
        UnfinishedInstallMenu::class,
        StartOverMenu::class,
        ExistingInstallMenu::class,
        ReplaceInstallMenu::class,
        InstallReviewMenu::class,
        InstallProgressMenu::class,
        InstallDockerMenu::class,
        InstallPermissionMenu::class,
        InstallGuideMenu::class,
        DockerAccessMenu::class,
        StartDockerMenu::class,
        WaitForDockerMenu::class,
        InstallFailureMenu::class,
        InstallReadyMenu::class,
        JournalOfflineMenu::class,
        DisconnectedMenu::class,
        LinkConfirmMenu::class,
        ChooseServerMenu::class,
        ConfirmGetMenu::class,
        ConfirmSendMenu::class,
        FolderNotConnectedMenu::class,
        OpenPageMenu::class,
        WaitingForOwnerMenu::class,
        FailureMenu::class,
        LeftoverLoginsMenu::class,
        SwitchKeyMenu::class,
        RunningConversationsMenu::class,
        TransferComparingMenu::class,
        TransferMovingMenu::class,
    ];

    /**
     * The other files written ahead of time, such as the texts the scripts print.
     *
     * @var list<class-string<PregeneratedFile>>
     */
    private const array FILES = [
        TerminalTextsFile::class,
        SkipFlagsFile::class,
        LoginFilesFile::class,
        PrivateFilesFile::class,
    ];

    /**
     * The folder the client installs on a user's machine: a step its screens run must lie in it.
     */
    private const string CLIENT_FOLDER = 'resources/terminal/';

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

        $missing = self::missingTargetsOf($files, $contents);

        if ($missing !== []) {
            return $this->reportMissing($missing);
        }

        return $this->compareOrWrite($files, $domains, $container, $contents);
    }

    /**
     * With --check names the files that differ; else writes every file, and once more when a domain's file lists them.
     *
     * @param  Filesystem  $files
     * @param  DomainRegistry  $domains
     * @param  Container  $container
     * @param  array<string, string>  $contents
     * @return int
     */
    private function compareOrWrite(Filesystem $files, DomainRegistry $domains, Container $container, array $contents): int
    {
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

        foreach ($domains->classesOf(PregeneratedFileProvider::class, self::filesOf(...)) as $class) {
            $file = $container->make($class);

            $contents[$file->path()] = $file->contents();
        }

        return $contents;
    }

    /**
     * Each step or screen a screen names that the release would not hold where it is run from: a step that is not
     * there, a screen that is not written, or, for a screen the client installs, a step outside the client's folder.
     *
     * @param  Filesystem  $files
     * @param  array<string, string>  $contents
     * @return list<string>
     */
    private static function missingTargetsOf(Filesystem $files, array $contents): array
    {
        $missing = [];

        foreach (self::MENUS as $menu) {
            $path = self::pathOf($menu);
            $isClientScreen = str_starts_with($path, self::CLIENT_FOLDER);
            $screen = self::screenOf($menu);

            foreach (self::stepsOf($screen) as $step) {
                $isShipped = $isClientScreen === false || str_starts_with($step, self::CLIENT_FOLDER);

                if ($files->missing(base_path($step)) || $isShipped === false) {
                    $missing[] = "{$path}: {$step}";
                }
            }

            foreach (self::screensOf($screen) as $shown) {
                if (array_key_exists($shown, $contents) === false) {
                    $missing[] = "{$path}: {$shown}";
                }
            }
        }

        return $missing;
    }

    /**
     * The steps a screen runs from its rows, buttons and keys.
     *
     * @param  array<array-key, mixed>  $screen
     * @return list<string>
     */
    private static function stepsOf(array $screen): array
    {
        return self::actionValuesOf($screen, 'run_step', 'step');
    }

    /**
     * The screens a screen shows from its rows, buttons and keys.
     *
     * @param  array<array-key, mixed>  $screen
     * @return list<string>
     */
    private static function screensOf(array $screen): array
    {
        return self::actionValuesOf($screen, 'show_menu', 'menu');
    }

    /**
     * The value of the name in every action of the type a screen names, at any depth.
     *
     * @param  array<array-key, mixed>  $screen
     * @param  string  $type
     * @param  string  $name
     * @return list<string>
     */
    private static function actionValuesOf(array $screen, string $type, string $name): array
    {
        $found = [];

        foreach ($screen as $key => $value) {
            $isAction = $key === 'onSelect' && is_array($value) && array_key_exists('type', $value) && $value['type'] === $type;
            $actionValue = $isAction && is_array($value['values'] ?? null) ? $value['values'][$name] ?? null : null;

            if (is_string($actionValue)) {
                $found[] = $actionValue;
            } elseif (is_array($value)) {
                array_push($found, ...self::actionValuesOf($value, $type, $name));
            }
        }

        return $found;
    }

    /**
     * Names each step or screen that is not there; ends with 1.
     *
     * @param  list<string>  $missing
     * @return int
     */
    private function reportMissing(array $missing): int
    {
        foreach ($missing as $target) {
            $this->error(__('core.terminal_menus.console.terminal_file_writer.missing', ['target' => $target]));
        }

        return self::FAILURE;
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
        return json_encode(self::screenOf($menu), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
    }

    /**
     * The screen as the array a terminal is given.
     *
     * @param  class-string<TerminalMenu>  $menu
     * @return array<string, mixed>
     */
    private static function screenOf(string $menu): array
    {
        return new $menu()->toMenuResponse()->toArray();
    }

    /**
     * The files the domain writes ahead of time.
     *
     * @param  PregeneratedFileProvider  $domain
     * @return list<class-string<PregeneratedFile>>
     */
    private static function filesOf(PregeneratedFileProvider $domain): array
    {
        return $domain->pregeneratedFiles();
    }
}
