<?php

declare(strict_types=1);

namespace Domain\Questions\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Options\Option;
use Domain\Questions\Enums\AnswererType;
use Domain\Questions\Enums\QuestionVerdict;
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
     * The version of what it shows, from 1.
     */
    public int $version { get; }

    /**
     * Whether what it shows was accepted or refused; none before an answer.
     *
     * @var Option<QuestionVerdict>
     */
    public Option $verdict { get; }

    /**
     * The words given with it; none when there were none.
     *
     * @var Option<string>
     */
    public Option $reason { get; }

    /**
     * @var Option<AnswererType>
     */
    public Option $answeredByType { get; }

    /**
     * @var Option<Carbon>
     */
    public Option $answeredAt { get; }
}
