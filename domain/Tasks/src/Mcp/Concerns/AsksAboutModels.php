<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Concerns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use Domain\Tasks\Dto\ModelAssignment;
use Domain\Tasks\Support\AssignedModels;
use Domain\Tasks\Support\ModelQuestions;
use Illuminate\Container\Container;
use Laravel\Mcp\Request;
use Override;

/**
 * Makes a tool that gives tasks ask first when the agent that gets one runs on a model above it.
 */
trait AsksAboutModels
{
    /**
     * The assignments of the call, read once: the tool is made anew for each call.
     *
     * @var list<list<ModelAssignment>>
     */
    private array $assigned = [];

    /**
     * The names of the tasks the call gives.
     *
     * @param  Request  $request
     * @return list<string>
     */
    abstract private function taskNamesIn(Request $request): array;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function questionFor(Request $request): Option
    {
        $questions = Container::getInstance()->make(ModelQuestions::class);
        $above = $questions->aboveAmong($this->assignedIn($request));
        $models = Container::getInstance()->make(AssignedModels::class);
        $moving = $models->movingAmong($above, self::holderIn($request), self::giver());

        return $questions->questionFor($moving);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keepAnswer(Request $request, string $answer): void
    {
        Container::getInstance()->make(ModelQuestions::class)->keepAnswer($this->assignedIn($request), $answer);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function remarkFor(Request $request): Option
    {
        return Container::getInstance()->make(ModelQuestions::class)->remarkFor($this->assignedIn($request));
    }

    /**
     * The tasks of the call with the model of who gets them.
     *
     * @param  Request  $request
     * @return list<ModelAssignment>
     */
    private function assignedIn(Request $request): array
    {
        $models = Container::getInstance()->make(AssignedModels::class);

        return $this->assigned[0] ??= $models->of($this->taskNamesIn($request), self::holderIn($request), self::giver());
    }

    /**
     * Who the call gives the tasks to.
     */
    private static function holderIn(Request $request): string
    {
        return $request->string('holder')->trim()->toString();
    }

    /**
     * The actor who gives.
     */
    private static function giver(): Actor
    {
        return Container::getInstance()->make(CurrentActor::class)->actor();
    }
}
