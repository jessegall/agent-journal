<?php

declare(strict_types=1);

namespace Tests\Questions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\QuestionsDomain;
use Domain\Questions\Triggers\OwnQuestionAnswered;
use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Models\Skill;
use Domain\Skills\SkillsDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OwnQuestionAnswered::class)]
#[RequiresOptionalDomain(SkillsDomain::class)]
#[RequiresOptionalDomain(QuestionsDomain::class)]
final class QuestionTriggerTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_answered_question_has_the_agent_that_asked_read_the_skill(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $data = CreateSkillData::new(name: 'answers', description: 'Read first.', body: '# Text');
        $rows = [['key' => 'question.answered']];

        $this->dispatch(new WriteShippedSkillCommand(ShippedSkillData::new('answers', $data, $rows)));

        $questionData = CreateQuestionData::new(title: 'Which database?', context: 'We need one.');
        $asked = $this->asActor($agent, fn () => $this->dispatch(new CreateQuestionCommand($questionData)));
        $frames = ActorFrame::query()->forActor($agent->actorId())->forTypes(['skills.read']);

        $this->assertFalse($frames->clone()->exists());

        $answerData = AnswerQuestionData::new('Postgres');

        $this->asActor($user, fn () => $this->dispatch(new AnswerQuestionCommand($asked->id, $answerData)));

        $this->assertSame([Skill::query()->shippedAs('answers')->sole()->id], $frames->sole()->data['unreadIds']);
    }
}
