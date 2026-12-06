<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Requests;

use App\Http\Requests\Concerns\ReadsIdempotencyKey;
use App\Http\Requests\Web\Concerns\ReadsRouteNumber;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A change of a task page's wait: the task by its route number, the other task by its number, the reason when the
 * wait is skipped, and the request key the Idempotency-Key header carries.
 */
#[Scoped]
final class TaskWaitRequest extends FormRequest
{
    use ReadsIdempotencyKey;
    use ReadsRouteNumber;

    public function __construct(#[Resolver]
        private readonly TaskResolver $taskResolver) {}

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            ...$this->idempotencyKeyRules(),
            'prerequisite' => [
                'required',
                'string',
                'regex:/^[1-9][0-9]{0,18}$/',
            ],
            'reason' => [
                'sometimes',
                'string',
                'max:'.Task::NOTE_CHARACTER_LIMIT,
            ],
        ];
    }

    public function taskId(): string
    {
        return $this->taskResolver->numbered($this->routeNumber('task'))->optional()->resolve()->getOrThrow(new NotFoundHttpException())->id;
    }

    public function prerequisiteId(): string
    {
        $number = (int) $this->string('prerequisite')->toString();
        $prerequisite = $this->taskResolver->numbered($number)->optional()->resolve();

        return $prerequisite->getOrThrow(new NotFoundHttpException())->id;
    }

    public function reason(): string
    {
        return trim($this->string('reason')->toString());
    }
}
