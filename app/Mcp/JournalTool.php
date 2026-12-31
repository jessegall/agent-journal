<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Reflection\Reflector;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\Contracts\Confirmable;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Model;
use JsonException;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Override;

/**
 * A tool of the journal, whose Description attribute holds the key of its text.
 */
abstract class JournalTool extends Tool
{
    /**
     * What the tool does, as an agent reads it, with that it may ask first when it can.
     */
    #[Override]
    public function description(): string
    {
        $described = __(parent::description());

        if (! $this instanceof Confirmable) {
            return $described;
        }

        $mayAsk = __('core.mcp.confirmation.may_ask');

        return "{$described} {$mayAsk}";
    }

    /**
     * The tool with its schemas, which are made once, as one call looks at them several times.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function toArray(): array
    {
        return once(fn (): array => parent::toArray());
    }

    /**
     * What stands beside the tool in the list of tools: how long its answer may be when it is given whole, and whether an
     * agent has it from the start.
     *
     * @template T of array<string, mixed>
     *
     * @param  T  $baseArray
     * @return T&array{_meta?: array<string, mixed>}
     */
    #[Override]
    public function mergeMeta(array $baseArray): array
    {
        if ($this->resolveAttribute(WholeOutput::class) !== null) {
            $this->setMeta(WholeOutput::MAX_SIZE_META);
        }

        if ($this->resolveAttribute(AlwaysLoaded::class) !== null) {
            $this->setMeta(AlwaysLoaded::META);
        }

        return parent::mergeMeta($baseArray);
    }

    /**
     * Whether the tool's own policies allow the signed-in actor the record, or the making of one for a model's class. A
     * tool without a policy for it allows nothing.
     *
     * @param  Model|class-string<Model>  $subject
     * @return bool
     */
    final protected function allows(Model|string $subject): bool
    {
        $gate = $this->gate();

        $policies = array_filter(
            [...Reflector::of($this)->attributes(Policy::class)],
            static fn (Policy $policy): bool => is_a($subject, $policy->model, true),
        );

        if ($policies === []) {
            return false;
        }

        return array_all($policies, static fn (Policy $policy): bool => $gate->allows($policy->ability, $subject));
    }

    /**
     * The response that gives a sentence as it is and anything else as JSON.
     *
     * @param  mixed  $output
     * @return Response
     *
     * @throws JsonException when the output cannot be written as JSON
     */
    final protected static function textResponseOf(mixed $output): Response
    {
        if (is_string($output)) {
            return Response::text($output);
        }

        $json = json_encode($output, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return Response::text($json);
    }

    /**
     * The gate that decides for the signed-in actor.
     */
    final protected function gate(): Gate
    {
        $app = Container::getInstance();
        $actor = $app->make(CurrentActor::class)->actor();

        return $app->make(Gate::class)->forUser($actor);
    }
}
