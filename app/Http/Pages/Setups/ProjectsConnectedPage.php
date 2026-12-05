<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\Projects\Resolvers\ProjectChoicesResolver;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Projects\Data\ProjectChoiceData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step after a project is connected: the projects the journal has now, a way to connect another, and the way on.
 */
#[TypeScript]
final class ProjectsConnectedPage extends SetupStepPageLayout
{
    public const string COMPONENT = 'setups/ProjectsConnected';

    public string $anotherChoice;

    public string $anotherLabel;

    /**
     * @var list<ProjectChoiceData>
     */
    #[Resolver(ProjectChoicesResolver::class)]
    #[DataCollectionOf(ProjectChoiceData::class)]
    public array $projectChoices;

    public function __construct()
    {
        $this->anotherChoice = 'another';
        $this->anotherLabel = 'Connect another project';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Project connected';
    }

    protected function line(): string
    {
        return 'Agents can now work on it.';
    }

    protected function primary(): SetupActionData
    {
        return new SetupActionData('Continue', 'continue');
    }

    protected function liveProps(): array
    {
        return [
            'cursor',
            'projectChoices',
        ];
    }
}
