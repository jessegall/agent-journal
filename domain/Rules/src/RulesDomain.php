<?php

declare(strict_types=1);

namespace Domain\Rules;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Search\Contracts\SearchProvider;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Commands\CreateRule\CreateRuleHandler;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Domain\Rules\Commands\DeleteRule\DeleteRuleHandler;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Commands\UpdateRule\UpdateRuleHandler;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Mcp\Tools\CreateRuleTool;
use Domain\Rules\Mcp\Tools\DeleteRuleTool;
use Domain\Rules\Mcp\Tools\UpdateRuleTool;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resources\RuleResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The Rules domain: a standing instruction for the whole project. The one way in for every other part.
 */
final readonly class RulesDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function handlers(): array
    {
        return [
            CreateRuleHandler::class,
            UpdateRuleHandler::class,
            DeleteRuleHandler::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateRuleTool::class,
            UpdateRuleTool::class,
            DeleteRuleTool::class,
        ];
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
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return ['rule' => Rule::class];
    }

    public function searchProvider(): SearchProvider
    {
        return new RuleSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    // ----------[ Reads ]----------

    /**
     * @return Option<Rule>
     */
    public function find(string $id): Option
    {
        return Rule::findById($id);
    }

    public function findOrFail(string $id): Rule
    {
        return Rule::query()->withId($id)->firstOrFail();
    }

    /**
     * Every rule, newest number first, for a list page to page.
     *
     * @return Builder<Rule>
     */
    public function listQuery(): Builder
    {
        return Rule::query()->newestNumberFirst();
    }

    // ----------[ Writes ]----------

    public function create(Actor $actor, CreateRuleData $data): RuleResource
    {
        return $this->commands->dispatch(new CreateRuleCommand($actor->getKey(), $data));
    }

    public function update(Actor $actor, string $ruleId, UpdateRuleData $data): RuleResource
    {
        return $this->commands->dispatch(new UpdateRuleCommand($actor->getKey(), $ruleId, $data));
    }

    public function delete(Actor $actor, string $ruleId): void
    {
        $this->commands->dispatch(new DeleteRuleCommand($actor->getKey(), $ruleId));
    }
}
