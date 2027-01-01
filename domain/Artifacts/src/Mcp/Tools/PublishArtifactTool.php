<?php

declare(strict_types=1);

namespace Domain\Artifacts\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\Attributes\MostQueries;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Artifacts\Commands\PublishArtifact\PublishArtifactCommand;
use Domain\Artifacts\Data\PublishArtifactData;
use Domain\Artifacts\Data\SentFileData;
use Domain\Artifacts\Data\TextEditData;
use Domain\Artifacts\Dto\SystemSwitch;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Resources\ArtifactResource;
use Domain\Artifacts\Support\ArtifactPublisher;
use Domain\Artifacts\Support\SystemAnswer;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Gives an artifact a new version from whole files or from the words that change.
 */
#[Name('artifacts_publish')]
#[RequiresSkill('artifacts')]
#[Policy(Artifact::class, Authorize::Update)]
#[Description('artifacts.mcp.tools.publish.description')]
#[MostQueries(64, 'it asks whether a public link waits, and keeps which screens are still worked on')]
final class PublishArtifactTool extends CommandTool
{
    /**
     * What a call names to draw without a design system.
     */
    private const string NO_SYSTEM = 'none';

    protected string $command = PublishArtifactCommand::class;

    /**
     * The design system the call at hand names, so its answer says which counts.
     *
     * @var Option<SystemSwitch>
     */
    private Option $switch;

    public function __construct(
        private readonly ArtifactPublisher $publisher,
        private readonly SystemAnswer $answer,
    ) {
        $this->switch = new None();
    }

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $edit = $schema->object([
            'old' => $schema->string()->description(__('artifacts.mcp.tools.publish.old.description'))->required(),
            'new' => $schema->string()->description(__('artifacts.mcp.tools.publish.new.description'))->required(),
        ]);

        $file = $schema->object([
            'path' => $schema->string()->description(__('artifacts.mcp.tools.publish.path.description'))->required(),
            'text' => $schema->string()->description(__('artifacts.mcp.tools.publish.text.description')),
            'edits' => $schema->array()->items($edit)
                ->description(__('artifacts.mcp.tools.publish.edits.description')),
            'upload' => $schema->string()->description(__('artifacts.mcp.tools.publish.upload.description')),
        ]);

        return [
            'artifact' => $schema->string()
                ->description(__('artifacts.mcp.tools.publish.artifact.description'))
                ->required(),
            'basedOn' => $schema->integer()
                ->description(__('artifacts.mcp.tools.publish.based_on.description'))
                ->required(),
            'change' => $schema->string()->description(__('artifacts.mcp.tools.publish.change.description'))->required(),
            'files' => $schema->array()->items($file)
                ->description(__('artifacts.mcp.tools.publish.files.description'))
                ->required(),
            'removed' => $schema->array()->items($schema->string())
                ->description(__('artifacts.mcp.tools.publish.removed.description')),
            'inProgress' => $schema->array()->items($schema->string())
                ->description(__('artifacts.mcp.tools.publish.in_progress.description')),
            'system' => $schema->string()->description(__('artifacts.mcp.tools.publish.system.description')),
        ];
    }

    /**
     * The command of the publish, with its files kept already.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $artifact = Artifact::query()->findOrFail($request->string('artifact')->toString());

        $this->publisher->assertMayPublish($artifact);

        $this->switch = $this->switchOf($artifact, $request);

        return $this->publisher->commandFor($artifact, $this->dataOf($request), $this->switch);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function withdraw(Command $command): void
    {
        if ($command instanceof PublishArtifactCommand) {
            $this->publisher->withdraw($command);
        }
    }

    /**
     * The design system the call draws the next version with; none when it names none.
     *
     * @param  Artifact  $artifact
     * @param  Request  $request
     * @return Option<SystemSwitch>
     */
    private function switchOf(Artifact $artifact, Request $request): Option
    {
        if (! $request->filled('system')) {
            return new None();
        }

        $named = $request->string('system')->toString();
        $systemId = $this->namedSystemId($named);

        return new Some($this->publisher->switchFor($artifact, $systemId));
    }

    /**
     * What the call changes, refused when a value is missing or of another type.
     */
    private function dataOf(Request $request): PublishArtifactData
    {
        $sent = $request->validate([
            'basedOn' => ['required', 'integer', 'min:0'],
            'change' => ['required', 'string'],
            'files' => ['array'],
            'files.*.path' => ['required', 'string'],
            'files.*.text' => ['string'],
            'files.*.upload' => ['string'],
            'files.*.edits' => ['array'],
            'files.*.edits.*.old' => ['required', 'string'],
            'files.*.edits.*.new' => ['present', 'string'],
            'removed' => ['array'],
            'removed.*' => ['string'],
            'inProgress' => ['array'],
            'inProgress.*' => ['string'],
        ]);

        $files = array_map($this->fileOf(...), array_values($request->array('files')));
        $removed = array_values($request->array('removed'));

        $inProgress = array_values($request->array('inProgress'));

        return PublishArtifactData::new((int) $sent['basedOn'], $files, $sent['change'], $removed, $inProgress);
    }

    /**
     * One file of the call.
     *
     * @param  array{path: string, text?: string, upload?: string, edits?: list<array{old: string, new: string}>}  $file
     * @return SentFileData
     */
    private function fileOf(array $file): SentFileData
    {
        $edits = $this->editsOf($file);

        return SentFileData::new($file['path'], $file['text'] ?? null, $edits, $file['upload'] ?? null);
    }

    /**
     * One change of words of the call.
     *
     * @param  array{old: string, new: string}  $edit
     * @return TextEditData
     */
    private function editOf(array $edit): TextEditData
    {
        return TextEditData::new($edit['old'], $edit['new']);
    }

    /**
     * The new version and that the screens follow by themselves.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if (! $result instanceof ArtifactResource) {
            return parent::outputOf($result);
        }

        $published = [
            'id' => $result->id,
            'number' => $result->number,
            'link' => "artifact:{$result->id}",
            'version' => $result->version,
            'screens' => $this->screensPrompt(),
        ];

        foreach ($this->switch as $switch) {
            $published['designSystem'] = $switch->system->map($this->answer->of(...))
                ->getOrCall($this->noSystemPrompt(...));
        }

        return $published;
    }

    /**
     * What an agent reads for a version that is drawn without a design system.
     */
    private function noSystemPrompt(): string
    {
        return __('artifacts.prompts.system.none');
    }

    /**
     * That the screens are still being made.
     */
    private function screensPrompt(): string
    {
        return __('artifacts.prompts.published.screens_follow');
    }

    /**
     * The system that was named, when one is wanted.
     *
     * @param  string  $named
     * @return Option<string>
     */
    private function namedSystemId(string $named): Option
    {
        if ($named === self::NO_SYSTEM) {
            return new None();
        }

        return new Some($named);
    }

    /**
     * The edits of the file, when it gives any.
     *
     * @param  array<string, mixed>  $file
     * @return mixed
     */
    private function editsOf(array $file): mixed
    {
        if (! array_key_exists('edits', $file)) {
            return null;
        }

        return array_map($this->editOf(...), $file['edits']);
    }
}
