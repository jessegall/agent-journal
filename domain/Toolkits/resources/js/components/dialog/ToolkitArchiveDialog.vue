<script setup lang="ts">
import { useForm, usePage } from "@inertiajs/vue3";
import { computed, reactive, ref, watch } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import LoadingText from "@components/feedback/LoadingText.vue";
import EntryField from "@components/form/EntryField.vue";
import Field from "@components/form/Field.vue";
import Select from "@components/form/Select.vue";
import { useHostedActions } from "@shared/usePageActions";
import { translate } from "@shared/translate";
import { verifyToolkitArchiveLimits } from "@generated/types/toolkits";
import type { ArchiveDialog, ToolkitArchiveFormData } from "@generated/types/toolkits";

/**
 * Tools made of a release archive: its link and SHA-256, and the programs in it. The archive is checked first, and what
 * was checked can be saved for as long as nothing in the form changes.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content?: ArchiveDialog;
}>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    close: [];
}>();

const COLUMNS = [
    {
        name: "member",
        label: translate("toolkits.frontend.archive.member"),
        placeholder: translate("toolkits.frontend.archive.member_placeholder"),
    },
    {
        name: "command",
        label: translate("toolkits.frontend.archive.command"),
        placeholder: translate("toolkits.frontend.archive.command_placeholder"),
    },
    {
        name: "arguments",
        label: translate("toolkits.frontend.archive.arguments"),
        placeholder: translate("toolkits.frontend.archive.arguments_placeholder"),
    },
];

// ----------[ State ]----------

const isSending = ref(false);
const form = reactive(valuesOf(props.content?.archive));

// ----------[ Composables ]----------

const page = usePage();
const { choose } = useHostedActions();

// ----------[ Computed ]----------

const platforms = computed(() =>
    (props.content?.archive.platforms ?? []).map((platform) => ({ value: platform, label: platform })),
);

const errors = computed<Record<string, string>>(() => page.props.errors);
const programsError = computed(() => Object.entries(errors.value).find(([field]) => field.startsWith("programs"))?.[1]);

const verification = computed(() => {
    const checked = props.content?.archive.verification;

    return checked && JSON.stringify(valuesOf(props.content?.archive)) === JSON.stringify(form) ? checked : null;
});

const isChecking = computed(() => verification.value?.archive.status === "checking");
const isFilled = computed(() => Boolean(form.name.trim() && form.url.trim() && form.sha256.trim()));

// ----------[ Watchers ]----------

watch(() => props.content?.archive, fill, { once: true });

// ----------[ Methods ]----------

function fill(content: ToolkitArchiveFormData | undefined): void {
    Object.assign(form, valuesOf(content));
}

function valuesOf(content?: ToolkitArchiveFormData) {
    const checked = content?.verification?.archive;

    return {
        name: checked?.name ?? "",
        url: checked?.url ?? "",
        sha256: checked?.sha256 ?? "",
        platform: checked?.platform ?? content?.platform ?? "",
        programs: (checked?.programs ?? [blankProgram()]).map(programOf),
    };
}

function blankProgram() {
    return { member: "", command: "", arguments: "--version" };
}

function programOf(program: { member: string; command: string; arguments: string }): Record<string, string> {
    return { member: program.member, command: program.command, arguments: program.arguments };
}

function requestVerification(): void {
    if (!props.content) return;

    trimValues();

    useForm({ ...form }).post(props.content.archive.verificationHref, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => (isSending.value = true),
        onFinish: () => (isSending.value = false),
    });
}

function trimValues(): void {
    form.name = form.name.trim();
    form.url = form.url.trim();
    form.sha256 = form.sha256.trim().replace(/^sha256:/, "");
    form.programs = form.programs.map((program) => ({
        ...program,
        member: program.member.trim(),
        command: program.command.trim(),
    }));
}

function save(): void {
    if (verification.value?.archive.status !== "checked") return;

    choose(verification.value.save);
    emit("close");
}
</script>

<template>
    <OpenedDialog
        size="lg"
        body-height="tall"
        :title="translate('toolkits.frontend.archive.title')"
        :close-label="translate('core.frontend.words.cancel')"
    >
        <div class="flex flex-col gap-4 px-4 py-3.5">
            <p class="text-small text-text-2">{{ translate("toolkits.frontend.archive.line") }}</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <Field
                    v-model="form.name"
                    :label="translate('toolkits.frontend.archive.name')"
                    :error="errors.name"
                    :maxlength="verifyToolkitArchiveLimits.name"
                    :placeholder="translate('toolkits.frontend.archive.name_placeholder')"
                    data-archive-name
                />
                <Field :label="translate('toolkits.frontend.archive.platform')">
                    <Select v-model="form.platform" :options="platforms" />
                </Field>
            </div>
            <Field
                v-model="form.url"
                :label="translate('toolkits.frontend.archive.url')"
                :hint="translate('toolkits.frontend.archive.url_hint')"
                :error="errors.url"
                :maxlength="verifyToolkitArchiveLimits.url"
                data-archive-url
            />
            <Field
                v-model="form.sha256"
                :label="translate('toolkits.frontend.archive.sha256')"
                :hint="translate('toolkits.frontend.archive.sha256_hint')"
                :error="errors.sha256"
                :maxlength="71"
                data-archive-sha256
            />
            <EntryField
                v-model="form.programs"
                :label="translate('toolkits.frontend.archive.programs')"
                :columns="COLUMNS"
                :add-label="translate('toolkits.frontend.archive.add')"
                :error="programsError"
            />
        </div>
        <template v-if="verification" #secondary>
            <template v-if="isChecking">
                <LoadingText :text="verification.line" />
            </template>
            <template v-else>
                <p
                    class="line-clamp-3 text-small"
                    :class="verification.archive.status === 'refused' ? 'text-danger-text' : 'text-text-2'"
                    aria-live="polite"
                    data-archive-result
                >
                    {{ verification.line }}
                </p>
            </template>
        </template>
        <template #actions>
            <SecondaryButton
                :disabled="!isFilled || isChecking || isSending"
                data-archive-verification
                @click="requestVerification"
            >
                {{ translate("toolkits.frontend.archive.verification") }}
            </SecondaryButton>
            <PrimaryButton :disabled="verification?.archive.status !== 'checked'" data-archive-save @click="save">
                {{ translate("core.frontend.words.save") }}
            </PrimaryButton>
        </template>
    </OpenedDialog>
</template>
