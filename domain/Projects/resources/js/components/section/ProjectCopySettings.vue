<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { watch } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import Field from "@components/form/Field.vue";
import type { ProjectCopySettingsData } from "@generated/types/projects";
import { translate } from "@shared/translate";

// ----------[ Setup ]----------

const props = defineProps<{
    settings: ProjectCopySettingsData;
}>();

// ----------[ State ]----------

const form = useForm({
    prepareCommand: props.settings.prepareCommand ?? "",
    alsoSend: props.settings.alsoSend.join("\n"),
});

// ----------[ Watchers ]----------

watch(
    () => [props.settings.prepareCommand ?? "", props.settings.alsoSend.join("\n")] as const,
    ([prepareCommand, alsoSend], [previousPrepareCommand, previousAlsoSend]) => {
        const nextPrepareCommand =
            form.prepareCommand === previousPrepareCommand ? prepareCommand : form.prepareCommand;
        const nextAlsoSend = form.alsoSend === previousAlsoSend ? alsoSend : form.alsoSend;

        form.defaults({ prepareCommand, alsoSend });
        form.prepareCommand = nextPrepareCommand;
        form.alsoSend = nextAlsoSend;
    },
);

// ----------[ Methods ]----------

function save(): void {
    if (props.settings.save.href === null) return;

    form.transform((data) => ({
        prepareCommand: data.prepareCommand.trim() || null,
        alsoSend: data.alsoSend
            .split("\n")
            .map((path) => path.trim())
            .filter(Boolean),
    })).post(props.settings.save.href, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => form.defaults(),
    });
}
</script>

<template>
    <div class="grid gap-4 px-6 py-4">
        <form class="grid gap-3" @submit.prevent="save">
            <Field
                v-model="form.prepareCommand"
                :label="translate('projects.frontend.copy.prepare')"
                :hint="translate('projects.frontend.copy.prepare_hint')"
                :error="form.errors.prepareCommand"
                multiline
                :rows="2"
            />
            <Field
                v-model="form.alsoSend"
                :label="translate('projects.frontend.copy.also_send')"
                :error="form.errors.alsoSend"
                :placeholder="translate('projects.frontend.copy.paths')"
                multiline
                :rows="2"
            />
            <template v-if="form.isDirty">
                <PrimaryButton class="justify-self-start" :disabled="form.processing" type="submit">
                    {{ settings.save.label }}
                </PrimaryButton>
            </template>
        </form>
        <div class="grid gap-2">
            <template v-if="settings.folders.length">
                <p class="font-medium">{{ translate("projects.frontend.copy.folders") }}</p>
            </template>
            <template v-if="settings.folders.length">
                <ul class="grid list-none gap-1">
                    <template v-for="folder in settings.folders" :key="folder.machine">
                        <li class="grid">
                            <span>{{ folder.machine }}</span>
                            <span class="break-all text-text-3">{{ folder.folder }}</span>
                        </li>
                    </template>
                </ul>
            </template>
            <PageActionButton class="justify-self-start" :action="settings.link" />
            <template v-if="settings.linkLine"><TerminalCommand :command="settings.linkLine" /></template>
        </div>
    </div>
</template>
