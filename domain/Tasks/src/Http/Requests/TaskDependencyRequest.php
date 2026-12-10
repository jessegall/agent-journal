<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Requests;

use App\Http\Requests\Concerns\ParsesIdempotencyKey;
use App\Http\Requests\Web\Concerns\ParsesRouteNumber;
use Domain\Tasks\Http\Resolvers\NumberedTaskResolver;
use Domain\Tasks\Models\Task;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A change of a task page's wait: the task by its route number, the other task by its number, the reason when the
 * wait is skipped, and the request key the Idempotency-Key header carries.
 *
 * @deprecated
 */
#[Scoped]
final class TaskDependencyRequest extends FormRequest
{
    use ParsesIdempotencyKey;
    use ParsesRouteNumber;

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
        $number = $this->routeNumber('task');
        $task = NumberedTaskResolver::withNumber($number)->resolve();

        return $task->getOrThrow(new NotFoundHttpException())->id;
    }

    public function prerequisiteId(): string
    {
        $number = (int) $this->string('prerequisite')->toString();
        $prerequisite = NumberedTaskResolver::withNumber($number)->resolve();

        return $prerequisite->getOrThrow(new NotFoundHttpException())->id;
    }

    public function reason(): string
    {
        return trim($this->string('reason')->toString());
    }
}
