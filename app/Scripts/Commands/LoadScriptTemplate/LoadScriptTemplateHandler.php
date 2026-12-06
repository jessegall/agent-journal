<?php

declare(strict_types=1);

namespace App\Scripts\Commands\LoadScriptTemplate;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Dtos\DraftReplacement;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ProfileDraftEdit;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Resolvers\Profiles\Scopes\ProfileDraftScope;
use App\Scripts\Enums\TemplateInsertion;
use App\Scripts\ScriptTemplateCatalogue;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;

// ----------[ Resolver Scopes ]----------

#[Scoped(ProfileDraft::class, new ProfileDraftScope())]

final readonly class LoadScriptTemplateHandler implements CommandHandler
{
    /**
     * @param  ProfileDraftResolver<ProfileDraft>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision')]
        private ProfileDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private ScriptTemplateCatalogue $templates,
        private ProfileDraftReader $drafts,

    ) {}

    public function handle(LoadScriptTemplateCommand $command): ProfileDraftData
    {
        ProfileDraft::createForKeys([$command->profile->key]);
        $draft = $this->draft->resolve();
        $load = $command->load;
        $draft->assertWorkingVersion($load->version);
        $this->applyTemplate($draft, $command);

        return $this->drafts->workingCopy($draft);
    }

    private function applyTemplate(ProfileDraft $draft, LoadScriptTemplateCommand $command): void
    {
        $load = $command->load;
        $working = $draft->workingSource();
        $template = $this->templates->sourceFor($load->template);

        $source = match ($load->insertion) {
            TemplateInsertion::Replace => $template,
            TemplateInsertion::Append => $working->appending($template),
        };

        $change = new DraftReplacement($load->version, 0, $working->text, $source->text);
        $draft->replaceWorkingSource($source);
        ProfileDraftEdit::create($draft, $change, $command->dispatchedBy());
    }
}
