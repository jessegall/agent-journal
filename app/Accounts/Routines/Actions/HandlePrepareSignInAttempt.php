<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\Routines\Data\SignInInput;
use App\Accounts\Routines\Data\SignInPlan;
use App\Accounts\Routines\SignInContainerPreparation;
use App\Accounts\Routines\SignInFolderService;
use App\Accounts\SignInAttemptLock;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Drivers\Routines\Data\StoredContainerStart;

final readonly class HandlePrepareSignInAttempt
{
    public function __construct(
        private SignInAttemptLock $lock,
        private SignInContainerPreparation $preparation,
        private SignInFolderService $folders,
    ) {}

    public function run(PrepareSignInAttempt $action, ActionIdentity $identity): ActionResult
    {
        $input = $action->attempt;
        $plan = $this->lock->within($input->attemptId, fn () => $this->prepare($input, $identity));
        $inverse = CleanSignInAttempt::forAttempt($input);

        return ActionResult::withUndo($plan, $inverse);
    }

    private function prepare(SignInInput $input, ActionIdentity $identity): SignInPlan
    {
        $attempt = $this->preparation->live($input);

        if ($attempt->volume_uid === null) {
            throw RoutineActionFailed::withCode('sign_in_uid_unavailable');
        }

        $this->folders->prepare($attempt, $attempt->volume_uid);
        $transport = $this->preparation->describe($attempt);
        $start = StoredContainerStart::fromTransport($transport, null);

        return SignInPlan::from(['attempt' => $input, 'start' => $start, 'folderEntryId' => $identity->entryId]);
    }
}
