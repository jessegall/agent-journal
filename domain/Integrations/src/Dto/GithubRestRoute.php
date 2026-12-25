<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\GithubRestForm;
use stdClass;

/**
 * One request about a repository that GitHub's REST API gets for a chat with a list of repositories.
 */
final class GithubRestRoute extends JournalDto
{
    /**
     * @param  string  $gives  the type of what comes back
     * @param  list<string>  $takes  the fields a change may hold
     * @param  Option<GithubRestForm>  $form  what it gives that is no record; none for a record alone
     */
    public function __construct(
        public readonly string $gives,
        public readonly array $takes = [],
        public readonly Option $form = new None(),
    ) {}

    /**
     * Whether a change may hold the field: one that is named, with a plain value or, for the inputs of a workflow, a record
     * of those.
     */
    public function holds(string $field, mixed $value): bool
    {
        $isInputs = $field === 'inputs' && $value instanceof stdClass;
        $given = $isInputs ? get_object_vars($value) : [$value];

        return in_array($field, $this->takes, true)
            && array_all($given, static fn (mixed $one): bool => $one === null || is_scalar($one));
    }

    /**
     * Whether it can give what is no record in this form.
     */
    public function isOf(GithubRestForm $form): bool
    {
        return $this->form->filter($form->is(...))->isDefined();
    }
}
