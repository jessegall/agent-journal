<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Projects\Resolvers\ProjectChoicesResolver;
use App\Http\Pages\Setups\Data\SetupCursorData;
use App\Http\Pages\Setups\Resolvers\SetupCursorResolver;
use App\Projects\Data\ProjectChoiceData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step after a project is connected: the projects the journal has now, a way to connect another, and the way on.
 */
#[TypeScript]
final class ProjectsConnectedPage extends PageObject
{
    public const string COMPONENT = 'setups/ProjectsConnected';

    public string $title;

    public string $line;

    public string $anotherChoice;

    public string $anotherLabel;

    public string $continueChoice;

    public string $continueLabel;

    /**
     * @var list<ProjectChoiceData>
     */
    #[Resolver(ProjectChoicesResolver::class)]
    #[DataCollectionOf(ProjectChoiceData::class)]
    public array $projectChoices;

    public function __construct(
        #[Resolver(SetupCursorResolver::class)]
        public readonly SetupCursorData $cursor,
    ) {
        $this->title = 'Connected your project';
        $this->line = 'Your agents can work in these projects now.';
        $this->anotherChoice = 'another';
        $this->anotherLabel = 'Connect another project';
        $this->continueChoice = 'continue';
        $this->continueLabel = 'Continue';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title;
    }

    protected function liveProps(): array
    {
        return [
            'cursor',
            'projectChoices',
        ];
    }
}
