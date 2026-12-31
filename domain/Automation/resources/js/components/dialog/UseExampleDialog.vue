<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import Checkbox from "@components/form/Checkbox.vue";
import FieldLabel from "@components/form/FieldLabel.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Select from "@components/form/Select.vue";
import Icon from "@components/icon/Icon.vue";
import type { UseExampleData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import { viewerZone } from "../../timeZones";

/**
 * Which automations come of the examples: all ticked but those that lack something in the chosen chat, and made paused
 * at once by one button.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content?: UseExampleData;
}>();

const TITLE = translate("automation.frontend.use_example.title");
const CHAT = translate("automation.frontend.draft.chat");

// ----------[ State ]----------

const chosen = ref<string[]>([]);
const form = useForm({});

// ----------[ Composables ]----------

const { close, reload } = useDialog();

// ----------[ Computed ]----------

const chats = computed(() => (props.content?.places ?? []).map(({ place, label }) => ({ value: place, label })));
const refusal = computed(() => Object.values(form.errors)[0]);

const place = computed({
    get: () => props.content?.place ?? "",
    set: (value) => reload({ data: { place: value } }),
});

// ----------[ Watchers ]----------

watch(() => props.content, tickAll, { immediate: true });

// ----------[ Methods ]----------

function tickAll(content: UseExampleData | undefined): void {
    chosen.value = (content?.examples ?? []).map(({ key }) => key).filter((key) => !content?.obstacles[key]);
}

function create(): void {
    if (!props.content) return;

    form.transform(() => ({ place: place.value, examples: chosen.value, timezone: viewerZone() })).post(
        props.content.createHref,
        { preserveScroll: true, preserveState: true, onSuccess: close },
    );
}
</script>

<template>
    <OpenedDialog :title="TITLE">
        <template v-if="content">
            <div class="flex h-full flex-col gap-4 overflow-y-auto px-4 py-4" data-use-example>
                <div>
                    <template v-for="example in content.examples" :key="example.key">
                        <label
                            class="flex items-start gap-2.5 border-b border-line py-2.5"
                            :data-example-choice="example.key"
                        >
                            <Checkbox
                                v-model="chosen"
                                class="mt-0.75"
                                :value="example.key"
                                :disabled="example.key in content.obstacles"
                            />
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-body text-text">{{ example.name }}</span>
                                <span class="flex items-center gap-1 text-small text-text-3">
                                    {{ example.when }}
                                    <Icon name="arrow" :size="12" class="flex-none text-text-4" />
                                    <span class="truncate">{{ example.action }}</span>
                                </span>
                            </span>
                            <template v-if="content.obstacles[example.key]">
                                <span class="flex-none text-small text-text-3" data-example-obstacle>
                                    {{ content.obstacles[example.key] }}
                                </span>
                            </template>
                        </label>
                    </template>
                </div>
                <template v-if="content.place">
                    <div>
                        <FieldLabel>{{ CHAT }}</FieldLabel>
                        <Select v-model="place" :options="chats" :aria-label="CHAT" data-example-chat />
                    </div>
                </template>
                <template v-else>
                    <FieldNote tone="hint">{{ translate("automation.frontend.start.no_chat") }}</FieldNote>
                </template>
                <template v-if="refusal">
                    <FieldNote tone="error">{{ refusal }}</FieldNote>
                </template>
            </div>
        </template>
        <template #secondary>
            <span class="text-small text-text-3">{{ translate("automation.frontend.use_example.paused") }}</span>
        </template>
        <template #actions>
            <GhostButton @click="close">{{ translate("core.frontend.words.cancel") }}</GhostButton>
            <PrimaryButton
                :disabled="chosen.length === 0 || !content?.place"
                :pending="form.processing"
                data-create-examples
                @click="create"
            >
                {{ translate("automation.frontend.use_example.create", { count: chosen.length }) }}
            </PrimaryButton>
        </template>
    </OpenedDialog>
</template>
