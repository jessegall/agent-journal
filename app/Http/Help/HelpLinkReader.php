<?php

declare(strict_types=1);

namespace App\Http\Help;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Help\HelpAddress;
use App\Engine\Help\HelpGuide;
use App\Engine\Help\HelpGuideReader;
use App\Engine\Help\HelpLibrary;
use App\Engine\Help\HelpPage;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Settings\SettingDeclarationRegistry;
use App\Http\Layouts\Settings\JournalSectionRegistry;
use App\Http\Support\DomainSettingsAddress;
use App\Mcp\ToolGroupCollector;
use Illuminate\Container\Attributes\Config;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;

/**
 * Leads the links a help page writes to where they open. A page names what it links to by its own name: help:tasks/start,
 * tool:tasks_create, setting:tasks.log_minutes or page:tasks.index. A page of the guide also links to files beside it and
 * to the code of the journal.
 */
final readonly class HelpLinkReader
{
    /**
     * What stands before the id of a heading in the HTML.
     */
    private const string ANCHOR_PREFIX = 'heading-';

    /**
     * A link that names what it leads to, with the word before it.
     */
    private const string NAMED = '/^(help|tool|setting|page):([^#]+)/';

    private const string OUTSIDE = '/^[a-z]+:/';

    public function __construct(
        private HelpLibrary $library,
        private ToolGroupCollector $tools,
        private Journal $journal,
        private JournalSectionRegistry $sections,
        private Router $router,
        private SettingDeclarationRegistry $settings,
        #[Config('journal.release.repository')]
        private string $repository,
        #[Config('journal.release.branch')]
        private string $branch,
    ) {}

    /**
     * The address the link of the page opens; the help itself for a link that leads nowhere.
     */
    public function addressOf(string $written, HelpPage $page): string
    {
        return $this->findAddressOf($written, $page)->getOrElse(route('help'));
    }

    /**
     * The address the link of the page opens; none for a link that leads nowhere.
     *
     * @param  string  $written
     * @param  HelpPage  $page
     * @return Option<string>
     */
    public function findAddressOf(string $written, HelpPage $page): Option
    {
        $fragment = self::fragmentOf($written);

        if (str_starts_with($written, '#')) {
            return $fragment;
        }

        if (preg_match(self::NAMED, $written, $found) === 1) {
            return $this->namedAddressOf($found[1], $found[2])
                ->map(static fn (string $address): string => implode([$address, ...$fragment]));
        }

        if (preg_match(self::OUTSIDE, $written) === 1) {
            return new Some($written);
        }

        $isInGuide = $page->subject === HelpGuide::KEY;

        return Option::when($isInGuide, fn (): string => $this->fileAddressOf(Str::before($written, '#'), $fragment));
    }

    /**
     * The heading of the page the link leads to; none for a link to a whole page.
     *
     * @param  string  $written
     * @return Option<string>
     */
    private static function fragmentOf(string $written): Option
    {
        return Option::fromArraysValue(explode('#', $written, 2), 1)
            ->map(static fn (string $anchor): string => '#'.self::ANCHOR_PREFIX.$anchor);
    }

    /**
     * The address of what the word and the name stand for; none for a name that is not there.
     *
     * @param  string  $word
     * @param  string  $name
     * @return Option<string>
     */
    private function namedAddressOf(string $word, string $name): Option
    {
        return match ($word) {
            'help' => $this->library->pageOf($name)->map(HelpAddress::of(...)),
            'tool' => $this->tools->groupWith($name)->map(static fn (): string => route('help.tools.show', $name)),
            'setting' => $this->settingAddressOf($name),
            default => Option::when($this->router->has($name), static fn (): string => route($name)),
        };
    }

    /**
     * The section of the settings that holds the one with the key; none for a key nothing declares, or a section this
     * reader has not.
     *
     * @param  string  $key
     * @return Option<string>
     */
    private function settingAddressOf(string $key): Option
    {
        foreach ($this->journal->domains()->make() as $domain) {
            if (self::declares($domain, $key)) {
                return new Some(DomainSettingsAddress::of($domain));
            }
        }

        return $this->settings->find($key)->flatMap($this->sectionAddressOf(...));
    }

    /**
     * The section of the journal's own settings that holds the setting; none for one this reader has not.
     *
     * @param  SettingDeclaration  $setting
     * @return Option<string>
     */
    private function sectionAddressOf(SettingDeclaration $setting): Option
    {
        $sections = [...$this->sections->all(), ...$this->sections->diagnostics()];
        $route = array_search($setting->group, $sections, true);

        return Option::when($route !== false, static fn (): string => route((string) $route));
    }

    /**
     * Whether the domain declares the setting.
     */
    private static function declares(Domain $domain, string $key): bool
    {
        return array_any($domain->settings(), static fn (SettingDeclaration $setting): bool => $setting->key === $key);
    }

    /**
     * The address of a file a page of the guide links to: another page of the guide, or a file of the journal where its code
     * is kept.
     *
     * @param  string  $file
     * @param  Option<string>  $fragment
     * @return string
     */
    private function fileAddressOf(string $file, Option $fragment): string
    {
        foreach ($this->library->guide()->pageNamed(self::pageNameOf($file)) as $page) {
            return implode([HelpAddress::of($page), ...$fragment]);
        }

        $path = self::pathFromRoot(HelpGuideReader::FOLDER."/{$file}");

        return "{$this->repository}/blob/{$this->branch}/{$path}";
    }

    /**
     * What the page of a file of the guide is called.
     */
    private static function pageNameOf(string $file): string
    {
        if ($file === HelpGuideReader::OPENING_FILE) {
            return HelpGuide::OPENING;
        }

        return Str::beforeLast($file, '.md');
    }

    /**
     * The path without the steps to the folder above.
     */
    private static function pathFromRoot(string $path): string
    {
        $kept = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                array_pop($kept);
            } else {
                $kept[] = $segment;
            }
        }

        return implode('/', $kept);
    }
}
