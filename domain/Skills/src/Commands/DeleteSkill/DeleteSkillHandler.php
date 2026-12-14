<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\DeleteSkill;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Publishing\Commands\CreateRemovedText\CreateRemovedTextCommand;
use App\Engine\Publishing\Data\CreateRemovedTextData;
use Domain\Skills\Models\Skill;
use Domain\Skills\Publishing\SkillFileSource;
use Generator;

#[Handles(DeleteSkillCommand::class)]
final readonly class DeleteSkillHandler extends CommandHandler
{
    /**
     * Deletes the skill and keeps who removed it.
     *
     * @param  Skill  $skill
     * @return Generator<int, AtomicCommandBatch, mixed, void>
     */
    public function handle(Skill $skill): Generator
    {
        $data = CreateRemovedTextData::from(['key' => SkillFileSource::pathOf($skill)->relative]);

        $skill->delete();

        yield $this->atomic(self::removalOf($data));
    }

    /**
     * Keeps who removed the text in this command's own transaction, so the publishing after it finds that.
     *
     * @param  CreateRemovedTextData  $data
     * @return Generator<int, CreateRemovedTextCommand, mixed, void>
     */
    private static function removalOf(CreateRemovedTextData $data): Generator
    {
        yield new CreateRemovedTextCommand($data);
    }
}
