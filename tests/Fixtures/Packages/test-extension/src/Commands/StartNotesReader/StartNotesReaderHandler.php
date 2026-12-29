<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\StartNotesReader;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Delegation\Contracts\DelegationApi;
use Domain\Delegation\DelegationDomain;
use Domain\TestExtension\Data\StartNotesReaderData;
use Domain\TestExtension\Models\Note;

#[Handles(StartNotesReaderCommand::class)]
#[RequiresOptionalDomain(DelegationDomain::class)]
final readonly class StartNotesReaderHandler extends CommandHandler
{
    /**
     * How many notes the child agent reads at most.
     */
    private const int NOTES_LIMIT = 50;

    public function __construct(private DelegationApi $delegation) {}

    /**
     * Starts the child agent with the notes and the question; the same question on the same notes starts none a second
     * time.
     */
    public function handle(StartNotesReaderData $data): void
    {
        $titles = Note::query()->latest('id')->limit(self::NOTES_LIMIT)->pluck('title');

        $work = __('test_extension.reader.work', [
            'notes' => $titles->implode("\n"),
            'question' => $data->question,
        ]);

        $this->delegation->dispatchAgent($data->profile, __('test_extension.reader.role'), $work);
    }
}
