<?php

declare(strict_types=1);

namespace Domain\Questions\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Options\Option;
use Domain\Questions\Enums\AnswererType;
use Illuminate\Support\Carbon;

/**
 * A question as other domains get it.
 */
interface QuestionContract extends ApiRecord
{
    public string $actorId { get; }

    public string $title { get; }

    public string $context { get; }

    /**
     * The words of the answer; none while it has none.
     *
     * @var Option<string>
     */
    public Option $answer { get; }

    /**
     * @var Option<AnswererType>
     */
    public Option $answeredByType { get; }

    /**
     * @var Option<Carbon>
     */
    public Option $answeredAt { get; }
}
