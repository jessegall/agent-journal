<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\DeleteSkill;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Publishing\Commands\CreateRemovedText\CreateRemovedTextCommand;
use App\Engine\Publishing\Data\CreateRemovedTextData;
use Domain\Skills\Models\Skill;
use Domain\Skills\Publishing\SkillFileSource;

#[Handles(DeleteSkillCommand::class)]
final readonly class DeleteSkillHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Deletes the skill and keeps who removed it.
     */
    public function handle(Skill $skill): void
    {
        $data = CreateRemovedTextData::from(['key' => SkillFileSource::pathOf($skill)->relative]);

        $skill->delete();

        $this->commands->dispatch(new CreateRemovedTextCommand($data));
    }
}
