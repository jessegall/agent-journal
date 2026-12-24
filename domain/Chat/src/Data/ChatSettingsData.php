<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The settings of a chat as its card shows them, each with whether it is on.
 */
#[TypeScript]
final class ChatSettingsData extends JournalData
{
    /**
     * @param  bool  $letsSubagentsReadOutside
     * @param  bool  $notifiesWhenBehind  whether its agent gets a notice when its copy of the project is behind
     * @param  bool  $isEditable  whether the viewer may change them
     * @param  string  $href  where a change is sent
     */
    public function __construct(
        public readonly bool $letsSubagentsReadOutside,
        public readonly bool $notifiesWhenBehind,
        public readonly bool $isEditable,
        public readonly string $href,
    ) {}
}
