<script setup lang="ts">
import { computed, ref, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Field from "@components/form/Field.vue";
import FieldLabel from "@components/form/FieldLabel.vue";
import Textarea from "@components/form/Textarea.vue";
import { translate } from "@shared/translate";
import type { CustomToolData, ImageTestData } from "@generated/types/toolkits";
import { useImageChange } from "../../composables/imageChanges";

/**
 * A tool written in place: its name, the Dockerfile lines that install it and the command that checks it. Test build
 * saves it and builds the image with it, without making that the image's good build; Save puts it in the image. A
 * draft that names a toolkit edits that custom tool; a new one edits the tool its first test saved.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    draft: CustomToolData;
    saveHref: string;
    testHref: string;
    test: ImageTestData | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ State ]----------

const name = ref(props.draft.name);
const lines = ref(props.draft.lines);
const check = ref(props.draft.check);
const toolkit = ref(props.draft.toolkit);
const hasTested = ref(false);

// ----------[ Composables ]----------

const { isSending, error, send } = useImageChange();

// ----------[ Computed ]----------

const shownTest = computed(() => (props.test && props.test.toolkit === toolkit.value ? props.test : null));

const title = computed(() =>
    props.draft.toolkit
        ? translate("toolkits.frontend.image_editor.edit_tool")
        : translate("toolkits.frontend.image_editor.new_tool"),
);

const payload = computed(() => ({
    name: name.value,
    lines: lines.value,
    check: check.value,
    toolkit: toolkit.value,
}));

// ----------[ Watchers ]----------

watch(
    () => props.test?.toolkit,
    (tested) => {
        if (hasTested.value && tested) toolkit.value = tested;
    },
);

// ----------[ Methods ]----------

function runTest(): void {
    hasTested.value = true;

    send(props.testHref, payload.value);
}

function save(): void {
    send(props.saveHref, payload.value, () => emit("close"));
}
</script>

<template>
    <form class="flex flex-col gap-3 rounded-card border border-line p-3" data-custom-tool @submit.prevent="save">
        <h3 class="font-semibold">{{ title }}</h3>
        <Field v-model="name" :label="translate('toolkits.frontend.image_editor.tool_name')" />
        <div class="flex flex-col gap-1">
            <FieldLabel>{{ translate("toolkits.frontend.image_editor.dockerfile") }}</FieldLabel>
            <Textarea v-model="lines" :rows="4" grows />
        </div>
        <Field
            v-model="check"
            :label="translate('toolkits.frontend.image_editor.check')"
            :placeholder="translate('toolkits.frontend.image_editor.check_hint')"
        />
        <template v-if="shownTest">
            <div class="flex flex-col gap-2" role="status" data-custom-tool-test>
                <StateBadge :label="shownTest.state.label" :tone="shownTest.state.tone" :pulses="shownTest.isRunning" />
                <template v-if="shownTest.output">
                    <pre class="overflow-x-auto text-small text-danger">{{ shownTest.output }}</pre>
                </template>
            </div>
        </template>
        <template v-if="error">
            <p class="text-small text-danger" role="alert">{{ error }}</p>
        </template>
        <div class="flex justify-end gap-2">
            <GhostButton size="small" @click="emit('close')">
                {{ translate("core.frontend.words.cancel") }}
            </GhostButton>
            <SecondaryButton size="small" :disabled="isSending" data-custom-tool-run-test @click="runTest">
                {{ translate("toolkits.frontend.image_editor.test") }}
            </SecondaryButton>
            <PrimaryButton size="small" type="submit" :disabled="isSending">
                {{ translate("core.frontend.words.save") }}
            </PrimaryButton>
        </div>
    </form>
</template>
