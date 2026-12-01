<script setup lang="ts">
import Button from "@library/Button";
import DriverMark from "@library/DriverMark";
import Icon from "@library/Icon";
import Popover from "@library/Popover";
import { useAppContext } from "@library/appContext";
import type { AgentOptionData } from "@generated/types/chat";
import { computed, nextTick, ref, useTemplateRef, watch } from "vue";
import AgentProjectDialog from "./AgentProjectDialog.vue";
import AgentRunSettings from "./AgentRunSettings.vue";
import StopConfirmation from "./StopConfirmation.vue";
import { useSessionEnd } from "../../../composables/useSessionEnd";
import { driverOf } from "../../../sessionLooks";

/**
 * The agent's own menu, opened upward from its name above the composer: a header naming the agent and its driver, its
 * Model and Effort, Switch driver, and End session in a section of its own, which asks first. It holds only this agent.
 */
const props = defineProps<{ agent: AgentOptionData }>();

const emit = defineEmits<{
    switchDriver: [];
    ended: [];
    chose: [setting: "model" | "effort", value: string];
}>();

defineSlots<{ trigger(): unknown }>();

const trigger = useTemplateRef<InstanceType<typeof Button>>("trigger");
const anchor = computed<HTMLElement | null>(() => trigger.value?.$el ?? null);
const controls = useTemplateRef<HTMLElement>("controls");
const isOpen = ref(false);
const isProjectOpen = ref(false);
const { viewer } = useAppContext();
const canChangeProject = computed(() => viewer.value.type === "owner" && !props.agent.isRetired);
const projectLabel = computed(() => props.agent.workspace?.project ?? "No project");

function openProject(): void {
    isProjectOpen.value = true;
    isOpen.value = false;
}

function closeProject(): void {
    isProjectOpen.value = false;
    anchor.value?.focus();
}

const driverLine = computed(() =>
    [props.agent.sessionDriverLabel, props.agent.sessionModel]
        .filter((part) => part !== null && part !== "")
        .join(" · "),
);
const canEnd = computed(() => props.agent.status.actions.some((action) => action.type === "stop"));
const isWorking = computed(() => props.agent.status.actions.some((action) => action.type === "interrupt"));

// The controls the arrows move between, in the order they show; a disabled End session is skipped.
const MENU_CONTROLS =
    "button[data-agent-model], button[data-agent-effort], [data-switch-driver], [data-agent-project], [data-end-session]:not([disabled])";

function focusables(): HTMLElement[] {
    return [...(controls.value?.querySelectorAll<HTMLElement>(MENU_CONTROLS) ?? [])];
}

// Opening puts the focus on Model, the first control; closing gives it back to the name, unless a dialog took it.
let isSwitchAsked = false;

watch(isOpen, async (open) => {
    await nextTick();

    if (open) {
        focusables()[0]?.focus();

        return;
    }

    if (!isEndAsked.value && !isProjectOpen.value && !isSwitchAsked) {
        anchor.value?.focus();
    }

    isSwitchAsked = false;
});

// Up and Down move between the menu's controls; a select that uses them for its own list keeps them.
function move(event: KeyboardEvent): void {
    if ((event.key !== "ArrowDown" && event.key !== "ArrowUp") || event.defaultPrevented) {
        return;
    }

    const items = focusables();
    const at = items.indexOf(document.activeElement as HTMLElement);
    const step = event.key === "ArrowDown" ? 1 : -1;
    event.preventDefault();
    items[Math.max(0, Math.min(items.length - 1, at + step))]?.focus();
}

function switchDriver(): void {
    isSwitchAsked = true;
    isOpen.value = false;
    emit("switchDriver");
}

const isEndAsked = ref(false);
const sessionEnd = useSessionEnd();

function askEnd(): void {
    isOpen.value = false;
    isEndAsked.value = true;
}

function closeEnd(): void {
    isEndAsked.value = false;
    sessionEnd.refusal.value = null;
    anchor.value?.focus();
}

// An end that went through closes the dialog and hands the focus to the chat's composer; a refused one stays open.
function endSession(): void {
    sessionEnd.end(props.agent, () => {
        if (sessionEnd.refusal.value === null) {
            isEndAsked.value = false;
            emit("ended");
        }
    });
}
</script>

<template>
    <div class="relative min-w-0 max-w-full">
        <Button
            variant="bare"
            ref="trigger"
            type="button"
            class="flex max-w-full items-center gap-2.5 rounded-field py-[3px] pr-1.5 pl-[3px] text-left hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus"
            aria-haspopup="dialog"
            :aria-expanded="isOpen"
            data-agent-menu-trigger
            @click="isOpen = !isOpen"
        >
            <slot name="trigger" />
        </Button>
        <Popover
            v-model:open="isOpen"
            :label="`${agent.name}'s menu`"
            :anchor="anchor"
            :width="300"
            placement="above"
            align="right"
        >
            <div ref="controls" class="flex flex-col" data-agent-menu @keydown="move">
                <div class="flex items-center gap-2 border-b border-line px-3 py-2.5">
                    <DriverMark :driver="driverOf(agent) ?? ''" :size="16" />
                    <span class="flex min-w-0 flex-col leading-[1.25]">
                        <b class="truncate text-body font-medium text-text">{{ agent.name }}</b>
                        <template v-if="driverLine !== ''">
                            <small class="truncate text-badge text-text-3" data-agent-driver-line>{{
                                driverLine
                            }}</small>
                        </template>
                    </span>
                </div>
                <AgentRunSettings :agent="agent" @chose="(setting, value) => emit('chose', setting, value)" />
                <div class="px-1.5 py-1">
                    <Button
                        variant="bare"
                        type="button"
                        class="flex w-full flex-col items-start rounded-field px-1.5 py-1 text-left leading-[1.25] hover:bg-hover focus-visible:bg-hover"
                        aria-haspopup="dialog"
                        data-switch-driver
                        @click="switchDriver"
                    >
                        <span class="text-body text-text">Switch driver</span>
                        <small class="text-badge text-text-3">Another driver or account</small>
                    </Button>
                </div>
                <template v-if="canChangeProject">
                    <div class="border-t border-line px-1.5 py-1">
                        <Button
                            variant="bare"
                            type="button"
                            class="flex w-full items-center justify-between gap-2 rounded-field px-1.5 py-1 text-left hover:bg-hover"
                            aria-haspopup="dialog"
                            data-agent-project
                            @click="openProject"
                        >
                            <span class="text-body text-text">Project</span>
                            <span class="truncate text-badge text-text-3">{{ projectLabel }}</span>
                        </Button>
                    </div>
                </template>
                <div class="border-t border-line px-1.5 py-1">
                    <Button
                        variant="bare"
                        type="button"
                        class="flex w-full items-center gap-2 rounded-field px-1.5 py-1 text-left text-body text-danger hover:bg-danger/10 focus-visible:bg-danger/10 disabled:text-text-4 disabled:hover:bg-transparent"
                        :disabled="!canEnd"
                        data-end-session
                        @click="askEnd"
                    >
                        <Icon name="power" :size="14" />
                        End session
                    </Button>
                </div>
            </div>
        </Popover>
        <template v-if="isProjectOpen">
            <AgentProjectDialog :agent="agent" @close="closeProject" />
        </template>
        <template v-if="isEndAsked">
            <StopConfirmation
                :agent-name="agent.name"
                :is-working="isWorking"
                :is-pending="sessionEnd.isPending.value"
                :refusal="sessionEnd.refusal.value"
                @confirm="endSession"
                @close="closeEnd"
            />
        </template>
    </div>
</template>
