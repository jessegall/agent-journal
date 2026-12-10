<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Task;

use App\Records\Numbers\NumberedReferenceRecognizer;

/**
 * Recognizes a whole input that is a task reference, such as task 2241, in any case.
 *
 * @deprecated
 */
final readonly class TaskReferenceRecognizer extends NumberedReferenceRecognizer
{
    protected function word(): string
    {
        return 'task';
    }
}
