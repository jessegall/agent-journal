<?php

declare(strict_types=1);

namespace Domain\TestExtension\Triggers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Triggers\Data\TriggerConditionData;
use Override;

/**
 * Any note the actor creates; it holds no value.
 */
final class NoteCreatedConditionData extends TriggerConditionData
{
    public const string KEY = 'test_extension.note_created';

    public function __construct()
    {
        parent::__construct(self::KEY);
    }

    /**
     * {@inheritDoc}
     *
     * @return Option<string>
     */
    #[Override]
    public function summary(): Option
    {
        return new None();
    }
}
