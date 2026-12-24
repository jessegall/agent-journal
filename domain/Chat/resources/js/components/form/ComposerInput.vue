<script setup lang="ts">
import { computed, onMounted, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import Textarea from "@components/form/Textarea.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { takePastedFiles } from "@shared/transferredFiles";
import { useMessageKeys } from "../../composables/useMessageKeys";
import ComposerAttach from "./ComposerAttach.vue";
import ComposerFiles from "./ComposerFiles.vue";
import ComposerInsertedLine from "./ComposerInsertedLine.vue";
import ComposerKeyLine from "./ComposerKeyLine.vue";

/**
 * The editable message, files, key insertion and action control in a chat composer.
 */

// ----------[ Types ]----------

type ComposerControl = {
    part: "attachments" | "field" | "action" | "toolbar";
    class: string;
};

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        placeholder: string;
        idleAction: "send" | "stop" | "stopping" | "rest";
        sendLabel: string;
        stopLabel?: string;
        isSending: boolean;
        controls: ComposerControl[];
        gridClass: string;
        rows: number;
        isReadonly?: boolean;
        isSendable?: boolean;
        disablesUnavailable?: boolean;
        filesClass?: string;
        keyLineClass?: string;
        actionAttrs?: Record<string, string | boolean>;
        focuses?: boolean;
    }>(),
    {
        isSendable: true,
        focuses: true,
    },
);

const emit = defineEmits<{
    send: [];
    stop: [];
    escape: [];
    up: [event: KeyboardEvent];
}>();

const body = defineModel<string>("body", { required: true });
const files = defineModel<File[]>("files", { required: true });
const expanded = defineModel<boolean>("expanded", { default: false });

// ----------[ State ]----------

const fields = useTemplateRef<InstanceType<typeof Textarea>[]>("fields");
const field = computed(() => fields.value?.[0] ?? null);

// ----------[ Composables ]----------

const { insertion, foundKey, isInsertionOpen, insert, removeFoundKey } = useMessageKeys(body, field);

// ----------[ Computed ]----------

const hasContent = computed(() => body.value.trim() !== "" || files.value.length > 0);
const action = computed(() => {
    if (props.isSending) return "sending";

    return hasContent.value ? "send" : props.idleAction;
});
const isReady = computed(
    () => action.value === "send" && hasContent.value && props.isSendable && foundKey.value === null,
);
const isStop = computed(() => action.value === "stop" || action.value === "stopping");
const isBusy = computed(() => action.value === "sending" || action.value === "stopping");
const isDisabled = computed(() => props.disablesUnavailable && action.value === "send" && !isReady.value);
const label = computed(() => (isStop.value && props.stopLabel ? props.stopLabel : props.sendLabel));

// ----------[ Watchers ]----------

watch(body, fitLayout, { flush: "post" });

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (props.focuses) focus();
});

// ----------[ Methods ]----------

function focus(): void {
    field.value?.focus();
}

function add(picked: File[]): void {
    files.value = [...files.value, ...picked];
    focus();
}

function remove(index: number): void {
    files.value = files.value.filter((_, position) => position !== index);
}

function send(): void {
    if (isReady.value) emit("send");
}

function act(): void {
    if (isStop.value) return emit("stop");

    send();
}

function fitLayout(text: string): void {
    if (props.rows > 1) return;

    expanded.value = text !== "" && (expanded.value || text.includes("\n") || isFieldWrapped());
}

function isFieldWrapped(): boolean {
    const element = field.value?.element;

    if (!element) return false;

    const lineHeight = Number.parseFloat(getComputedStyle(element).lineHeight);

    return element.scrollHeight > lineHeight * 1.5;
}

// ----------[ Exports ]----------

defineExpose({ action, focus, send });
</script>

<template>
    <template v-if="foundKey !== null">
        <ComposerKeyLine
            :class="keyLineClass"
            :is-savable="insertion !== null"
            @remove="removeFoundKey"
            @save="isInsertionOpen = true"
        />
    </template>
    <ComposerInsertedLine :text="body" />
    <template v-if="files.length > 0">
        <ComposerFiles :class="filesClass" :files="files" @remove-file="remove" />
    </template>
    <div class="grid min-w-0 items-center" :class="gridClass">
        <template v-for="control in controls" :key="control.part">
            <SwitchCase :value="control.part">
                <template #attachments>
                    <span class="flex items-center" :class="control.class" @click.stop>
                        <ComposerAttach @add="add" />
                        <template v-if="insertion">
                            <PageComponent
                                :named="insertion"
                                v-model:open="isInsertionOpen"
                                :found-key="foundKey"
                                @insert="insert"
                            />
                        </template>
                    </span>
                </template>
                <template #field>
                    <Textarea
                        ref="fields"
                        v-model="body"
                        bare
                        grows
                        size="body"
                        name="body"
                        :rows="rows"
                        :readonly="isReadonly"
                        :placeholder="placeholder"
                        :aria-label="placeholder"
                        class="block w-full border-0"
                        :class="control.class"
                        @keydown.enter.exact.prevent="send"
                        @keydown.escape="emit('escape')"
                        @keydown.up.exact="emit('up', $event)"
                        @paste="takePastedFiles($event, add)"
                    />
                </template>
                <template #action>
                    <template v-if="action !== 'rest'">
                        <span class="flex" :class="control.class" data-chat-action-place>
                            <IconButton
                                :icon="isStop ? 'stop-filled' : 'enter'"
                                size="lg"
                                :label="label"
                                :strong="action === 'send' && !isDisabled"
                                :busy="isBusy"
                                :disabled="isDisabled"
                                :data-chat-action="action"
                                v-bind="actionAttrs"
                                @click.stop="act"
                            />
                        </span>
                    </template>
                </template>
                <template #toolbar>
                    <div class="flex min-w-0 items-center gap-0.5" :class="control.class"><slot name="toolbar" /></div>
                </template>
            </SwitchCase>
        </template>
    </div>
</template>
