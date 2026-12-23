<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Data\JournalResource;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Records\Exceptions\RecordNamedByNumber;
use App\Engine\Reflection\Reflector;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Mcp\Attributes\SensitiveTool;
use App\Mcp\Events\ToolRefused;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use JsonException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Throwable;

/**
 * An MCP tool that runs one command as the current actor and answers with what is new to the agent. A tool names itself
 * <subject>_<verb> and names its command, which is filled from the tool's arguments.
 */
abstract class CommandTool extends JournalTool
{
    /**
     * The command a call of the tool runs.
     *
     * @var class-string<Command>
     */
    abstract protected string $command { get; }

    /**
     * Runs the tool's command and answers with what it gave back, or with why it was refused, which it also raises for
     * the run that called it.
     *
     * @param  Request  $request
     * @param  CommandBus  $commands
     * @param  CurrentRun  $run
     * @param  Dispatcher  $events
     * @return Response
     *
     * @throws JsonException when what the command gave back cannot be written as JSON
     */
    final public function handle(Request $request, CommandBus $commands, CurrentRun $run, Dispatcher $events): Response
    {
        try {
            $command = $this->commandFor($request);

            $this->authorize($command);

            $result = $commands->dispatch($command);
        } catch (RecordNamedByNumber|RecordMissing|ModelNotFoundException|AuthorizationException $failure) {
            return $this->missingResponseOf($failure, $run, $events);
        } catch (DomainRefusal $refusal) {
            return $this->refusalOf($refusal, $run, $events);
        }

        $output = $this->outputOf($result);

        if ($output instanceof JournalResource) {
            $output = ToolReceipt::ofCall($this, $request)->fieldsOf($output);
        }

        return self::responseOf($output);
    }

    /**
     * What a tool answers about a record that is gone or that the actor may not use. A tool with a policy says the same for
     * both.
     */
    private function missingResponseOf(Throwable $failure, CurrentRun $run, Dispatcher $events): Response
    {
        if (Reflector::of($this)->hasAttribute(Policy::class)) {
            return Response::error(__('core.policy.unavailable'));
        }

        return $this->refusalOf(self::inWords($failure), $run, $events);
    }

    /**
     * The refusal that names the record a query did not find; any other failure as it is.
     */
    private static function inWords(Throwable $failure): Throwable
    {
        if (! $failure instanceof ModelNotFoundException) {
            return $failure;
        }

        return Option::fromValue($failure->getModel())->map(RecordMissing::of(...))->getOrElse($failure);
    }

    /**
     * Refuses the command unless every policy of the tool allows it.
     */
    private function authorize(Command $command): void
    {
        foreach (Reflector::of($this)->attributes(Policy::class) as $policy) {
            $this->authorizeTargets($command, $policy);
        }
    }

    /**
     * The answer to a refused call, raised for the run that called the tool; a failure that is no refusal goes on.
     */
    private function refusalOf(Throwable $failure, CurrentRun $run, Dispatcher $events): Response
    {
        if (! $failure instanceof DomainRefusal) {
            throw $failure;
        }

        foreach ($run->origin() as $origin) {
            $events->dispatch(new ToolRefused($this->name(), $origin, $this->keptReasonOf($failure)));
        }

        return Response::error($failure->getMessage());
    }

    /**
     * Refuses the call unless the policy allows the signed-in actor every record of its class the command names.
     */
    private function authorizeTargets(Command $command, Policy $policy): void
    {
        $gate = $this->gate();
        $model = $policy->model;

        if ($policy->ability->is(Authorize::Create)) {
            $gate->authorize($policy->ability, $model);

            return;
        }

        $idsByModel = self::recordIdsIn($command);
        $ids = $idsByModel[$model] ?? [];

        if ($ids === []) {
            throw new ModelNotFoundException();
        }

        foreach (self::queryOf($model, $idsByModel)->findOrFail($ids) as $record) {
            $gate->authorize($policy->ability, $record);
        }
    }

    /**
     * The ids of the records the command names, as a target or as a child, by their class.
     *
     * @param  Command  $command
     * @return array<class-string<Model>, list<string>>
     */
    private static function recordIdsIn(Command $command): array
    {
        $ids = [];

        foreach (Reflector::of($command)->properties() as $property) {
            foreach ($property->findAttribute(Target::class) as $target) {
                $ids[] = $target->rootIdsIn($command);
            }

            foreach ($property->findAttribute(Child::class) as $child) {
                $ids[] = $child->childIdsIn($command);
            }
        }

        return array_map(array_unique(...), array_merge_recursive([], ...$ids));
    }

    /**
     * The records of the class the command may name: for a child, those of the roots it names.
     *
     * @param  class-string<Model>  $model
     * @param  array<class-string<Model>, list<string>>  $idsByModel
     * @return Builder<Model>
     */
    private static function queryOf(string $model, array $idsByModel): Builder
    {
        if (! is_subclass_of($model, ChildModel::class)) {
            return $model::query();
        }

        $rootClass = $model::rootClass();
        $roots = $rootClass::query()->whereKey($idsByModel[$rootClass] ?? []);

        return $model::queryUnder($roots);
    }

    /**
     * Why the call was refused, as it may be kept; a sensitive tool's own reason only reaches the agent that called it.
     */
    private function keptReasonOf(DomainRefusal $refusal): string
    {
        if (SensitiveTool::isOn(static::class)) {
            return __('core.mcp.command_tool.refused');
        }

        return $refusal->getMessage();
    }

    /**
     * The response that gives a sentence as it is and anything else as JSON.
     *
     * @param  mixed  $output
     * @return Response
     *
     * @throws JsonException when the output cannot be written as JSON
     */
    private static function responseOf(mixed $output): Response
    {
        if (is_string($output)) {
            return Response::text($output);
        }

        $json = json_encode($output, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return Response::text($json);
    }

    /**
     * What the tool answers with: what its command gave back, or that it is done when that is nothing, unless the tool
     * says more. Of a record the agent only gets the receipt.
     */
    protected function outputOf(mixed $result): mixed
    {
        return $result ?? __('core.mcp.command_tool.done');
    }

    /**
     * The command filled from the tool's arguments; a tool that has to look something up for it builds it itself.
     */
    protected function commandFor(Request $request): Command
    {
        $types = Container::getInstance()->make(RecordTypeRegistry::class);

        return new CommandBuilder()->build($this->command, new ToolCommandInput($request, $types));
    }
}
