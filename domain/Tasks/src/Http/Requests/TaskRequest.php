<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Requests;

use App\Http\Requests\Concerns\ParsesOptionalInput;
use App\Http\Requests\Web\Concerns\ParsesCommentsPage;
use App\Http\Requests\Web\Concerns\ParsesRouteValue;
use App\Http\Requests\Web\TargetFormRequest;
use App\Http\RouteNumber;
use Domain\Tasks\Dtos\TaskBriefLocation;
use Domain\Tasks\Exceptions\TaskLocationUnavailable;
use Domain\Tasks\Http\Requests\Concerns\ParsesTaskFilters;
use Domain\Tasks\Http\Resolvers\NumberedTaskResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The task a record page shows, named by its number in the route; a number no task has is not found. Its query may ask
 * for the task's Logs, with an older page, or a page of its Proofs.
 *
 * @deprecated
 */
#[Scoped]
final class TaskRequest extends TargetFormRequest
{
    use ParsesCommentsPage;
    use ParsesOptionalInput;
    use ParsesRouteValue;
    use ParsesTaskFilters;

    /**
     * The query value that names the proof an older page of proofs starts after.
     */
    public const string PROOFS_AFTER = 'proofs_after';

    public const string LOGS_BEFORE = 'logs_before';

    protected function targetParameter(): string
    {
        return 'task';
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            self::LOGS_BEFORE => [
                'nullable',
                'string',
                'regex:/^[0-9a-hjkmnp-tv-z]{26}:(n|[0-9]{1,10}),(n|[0-9]{1,10})$/i',
            ],
            'proofs_after' => [
                'nullable',
                'string',
                'max:26',
            ],
            'commentsAfter' => [
                'nullable',
                'string',
                'max:26',
            ],
            'prerequisite_q' => [
                'nullable',
                'string',
                'max:200',
            ],
            ...$this->filterRules(),
        ];
    }

    /**
     * The words a prerequisite search asks for; '' when the reader searches nothing.
     */
    public function prerequisiteSearch(): string
    {
        return trim($this->string('prerequisite_q')->toString());
    }

    /**
     * The cursor of the older Logs page the reader asked for; '' when it asked for none. A cursor of another task is
     * refused.
     *
     * @throws ValidationException
     */
    public function logsBefore(): string
    {
        $before = $this->string(self::LOGS_BEFORE)->toString();

        if ($before !== '' && ! str_starts_with($before, $this->targetId().':')) {
            throw ValidationException::withMessages([self::LOGS_BEFORE => 'This cursor belongs to another task.']);
        }

        return $before;
    }

    /**
     * The proof after which the reader asked for the next page; null for the newest.
     */
    public function proofsAfter(): string|null
    {
        return $this->optionalString(self::PROOFS_AFTER);
    }

    /**
     * The place in the brief a search opened the task at.
     *
     * @throws TaskLocationUnavailable
     */
    public function excerpt(): TaskBriefLocation
    {
        return TaskBriefLocation::fromId($this->routeText('excerpt'));
    }

    /**
     * Whether a search opened the Logs tab at one log line.
     */
    public function isAskingForEntry(): bool
    {
        return $this->hasRouteValue('entry');
    }

    /**
     * The log line a search opened the Logs tab at; ask isAskingForEntry() first.
     */
    public function entryId(): string
    {
        return $this->routeText('entry');
    }

    /**
     * A task's address names its number; a number no task has is not found.
     */
    protected function idOf(string $value): string
    {
        $number = RouteNumber::of($value);

        return NumberedTaskResolver::withNumber($number)->resolve()->getOrThrow(new NotFoundHttpException())->id;
    }
}
