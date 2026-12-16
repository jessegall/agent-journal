<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Bus\Command;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\RootModel;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\States\ActorState;
use Laravel\Mcp\Server\Tool;

/**
 * A domain built on the engine: the one class another domain, a page, a listener or a tool uses. It lists by hand what
 * the domain registers; nothing is found by scanning.
 */
interface Domain
{
    /**
     * The domain's name as people read it, such as Memory.
     */
    public function title(): string;

    /**
     * A short introduction of what the domain does for a person, shown under its title.
     */
    public function description(): string;

    /**
     * The domains this one cannot work without, and those it has something extra for.
     */
    public function dependencies(): DependencyDeclaration;

    /**
     * The domain's API: the one class code outside the domain reads and writes it through.
     *
     * @return class-string<DomainApi>
     */
    public function api(): string;

    /**
     * The domain's commands; the bus finds each one's handler beside it, <Verb><Model>Handler.
     *
     * @return list<class-string<Command>>
     */
    public function commands(): array;

    /**
     * The domain's MCP tools.
     *
     * @return list<class-string<Tool>>
     */
    public function tools(): array;

    /**
     * The listeners of the domain, by the event each handles.
     *
     * @return array<class-string, list<class-string>>
     */
    public function listeners(): array;

    /**
     * The folder of the domain's migrations.
     */
    public function migrations(): string;

    /**
     * The domain's route files, loaded with the web middleware.
     *
     * @return list<string>
     */
    public function routes(): array;

    /**
     * The roots the domain offers as records, by the short word that names their type.
     *
     * @return array<string, class-string<RootModel>>
     */
    public function recordTypes(): array;

    /**
     * What finds the domain's records that hold some words.
     */
    public function searchProvider(): SearchProvider;

    /**
     * The settings the domain reads, each with its default.
     *
     * @return list<SettingDeclaration>
     */
    public function settings(): array;

    /**
     * The domain's actor states, its roots among them.
     *
     * @return list<class-string<ActorState>>
     */
    public function states(): array;

    /**
     * The pages the domain puts in the side navigation.
     */
    public function navigation(): Navigation;
}
