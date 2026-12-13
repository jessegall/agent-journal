<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Reviews;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Concerns\HasStates;
use App\Deprecated\States\Contracts\Work\IncomingWorkProvider;
use App\Deprecated\Records\Contracts\StateProvider;
use App\Deprecated\Settings\Contracts\SettingsProvider;
use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\Reviews\Settings\ReviewSetting;
use Tests\Fixtures\Domains\Reviews\States\ReviewState;
use Tests\Fixtures\Domains\Reviews\Work\ReviewInbox;

final class ReviewsDomain extends Domain implements IncomingWorkProvider, SettingsProvider, StateProvider
{
    use HasStates;

    public function description(): string
    {
        return 'A fixture domain that declares a setting of every type.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    public function incomingWork(): array
    {
        return [ReviewInbox::class];
    }

    public function states(): array
    {
        return [ReviewState::class];
    }

    public function settings(): ReviewSetting
    {
        return new ReviewSetting();
    }
}
