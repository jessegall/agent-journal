<?php

declare(strict_types=1);

namespace Domain\TestExtension\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Events\IntegrationChangeDecided;
use Domain\Integrations\IntegrationsDomain;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Illuminate\Support\Str;

/**
 * Creates a note of each decision on a change at a service.
 */
#[RequiresOptionalDomain(IntegrationsDomain::class)]
final readonly class KeepDecidedChange
{
    private const int SHOWN_CHARACTERS = 150;

    public function __construct(private CommandBus $commands) {}

    /**
     * Creates the note of the decision.
     */
    public function handle(IntegrationChangeDecided $decided): void
    {
        $words = __('test_extension.note_of_decision', [
            'title' => $decided->title,
            'status' => $decided->status->value,
            'reason' => $decided->reason->getOrElse('-'),
        ]);

        $line = Str::limit($words, self::SHOWN_CHARACTERS);

        $this->commands->dispatch(new CreateTestNoteCommand(CreateNoteData::new($line)));
    }
}
