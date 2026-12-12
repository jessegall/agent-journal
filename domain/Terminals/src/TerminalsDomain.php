<?php

declare(strict_types=1);

namespace Domain\Terminals;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Projects\ProjectsDomain;
use Domain\Terminals\Commands\CreateTerminalSession\CreateTerminalSessionCommand;

/**
 * The Terminals domain: Claude or Codex started on the user's own machine, in a linked folder, as an agent of the
 * journal.
 */
final readonly class TerminalsDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [
            ActorsDomain::class,
            AgentsDomain::class,
            ProjectsDomain::class,
        ];
    }

    public function api(): string
    {
        return TerminalsApi::class;
    }

    public function commands(): array
    {
        return [
            CreateTerminalSessionCommand::class,
        ];
    }

    public function mcpTools(): array
    {
        return [];
    }

    public function listeners(): array
    {
        return [];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [];
    }

    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    public function navigation(): Navigation
    {
        return Navigation::none();
    }

    public function childPages(): array
    {
        return [];
    }
}
