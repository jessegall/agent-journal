<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions\Data;

use App\Accounts\Models\SignInAttempt;
use App\Accounts\Routines\Data\SignInInput;
use App\Accounts\Routines\Data\SignInPlan;
use App\Bus\Routines\Contracts\RoutineData;
use App\Drivers\Routines\Data\ContainerReference;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

final class CleanSignInAttempt extends Data implements RoutineData
{
    public function __construct(
        public readonly SignInInput $attempt,
        public readonly ContainerReference|null $container = null,
        #[Ulid]
        public readonly string|null $folderEntryId = null,
    ) {}

    public static function fromAttempt(SignInAttempt $attempt): self
    {
        $input = SignInInput::from(['attemptId' => $attempt->id]);

        return self::forAttempt($input);
    }

    public static function forAttempt(SignInInput $attempt): self
    {
        return self::make($attempt);
    }

    public static function prepared(SignInPlan $plan, ContainerReference $container): self
    {
        return self::make($plan->attempt, $container, $plan->folderEntryId);
    }

    private static function make(
        SignInInput $attempt,
        ContainerReference|null $container = null,
        string|null $folderEntryId = null,
    ): self {
        return self::from(['attempt' => $attempt, 'container' => $container, 'folderEntryId' => $folderEntryId]);
    }
}
