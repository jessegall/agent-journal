<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\LoadScriptTemplate;

use App\Bus\Attributes\Atomic;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Profiles\Commands\OpenProfileDrafts\OpenProfileDraftsCommand;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Dtos\DraftReplacement;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileDraftScope;
use Domain\Profiles\Support\ProfileDraftValidator;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Enums\TemplateInsertion;
use Domain\Scripts\Resolvers\ScriptTemplateResolver;
use Domain\Scripts\Support\ScriptExampleLibrary;
use Generator;
use Illuminate\Support\Str;

#[Atomic]

final readonly class LoadScriptTemplateHandler extends ProfileCommandHandler
{
    /**
     * @param  ProfileDraftResolver<ProfileDraft>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision'), Scoped(new ProfileDraftScope())]
        private ProfileDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private ScriptExampleLibrary $examples,
        private ProfileDraftValidator $drafts,

    ) {}

    /**
     * @return Generator<int, OpenProfileDraftsCommand, mixed, ProfileDraftData>
     */
    public function handle(LoadScriptTemplateCommand $command): Generator
    {
        yield new OpenProfileDraftsCommand([$command->profile->key]);

        $draft = $this->draft->resolve();

        $load = $command->load;

        $draft->assertWorkingVersion($load->version);
        $this->applyTemplate($draft, $command);

        $source = $draft->workingSource();

        return $this->drafts->checked($draft->profile_key, $draft->revision, $source, $draft->working_version);
    }

    private function applyTemplate(ProfileDraft $draft, LoadScriptTemplateCommand $command): void
    {
        $load = $command->load;
        $working = $draft->workingSource();
        $template = $this->templateSource($load->template);

        $source = match ($load->insertion) {
            TemplateInsertion::Replace => $template,
            TemplateInsertion::Append => $working->appending($template),
        };

        $change = new DraftReplacement($load->version, 0, $working->text, $source->text);
        $draft->replaceWorkingSource($source);
        $draft->createProfileDraftEdit($change, $command->actor());
    }

    /**
     * The source of a saved template by its id, or of a shipped example by its key.
     *
     * @throws ProfileDraftRefused when neither is there
     */
    private function templateSource(string $id): ScriptSource
    {
        $missing = ProfileDraftRefused::templateMissing();

        if (Str::isUlid($id)) {
            $template = ScriptTemplateResolver::option($id)->resolve()->getOrThrow($missing);

            return $template->script_source;
        }

        $example = $this->examples->findByKey($id) ?? throw $missing;

        return ScriptSource::from(['text' => $example->source]);
    }
}
