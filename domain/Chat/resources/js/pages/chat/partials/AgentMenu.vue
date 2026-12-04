<script setup lang="ts">
import NameBlock from "@components/Text/NameBlock.vue";
import Button from "@components/button/Button.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Icon from "@components/icon/Icon.vue";
import IconButton from "@components/button/IconButton.vue";
import Popover from "@components/menu/Popover.vue";
import Spinner from "@components/feedback/Spinner.vue";
import { chatAgentProjects, load, LoaderCancelled } from "@shared/loaders";
import type { AgentOptionData, AgentProjectsData } from "@generated/types/chat";
import { computed, nextTick, ref, useTemplateRef, watch } from "vue";
import AgentDispatchSettings from "./AgentDispatchSettings.vue";
import AgentProjectsDialog from "./AgentProjectsDialog.vue";
import AgentRunSettings from "@components/agents/AgentRunSettings.vue";
import RemoveChatDialog from "./RemoveChatDialog.vue";
import StopConfirmation from "./StopConfirmation.vue";
import { useChatSplit } from "../../../composables/useChatSplit";
import { useSessionEnd } from "../../../composables/useSessionEnd";
import { driverOf } from "../../../sessionLooks";

/**
 * The agent's own menu, opened upward from its name above the composer: a header naming the agent and its driver, with
 * the clock that shows its recent activity beside the chat, its Model and Effort, Switch driver, and in a section of its
 * own End session while the session runs, or Remove chat for the owner once it stopped; both ask first.
 */
const props = defineProps<{ agent: AgentOptionData; removal?: { inboxId: string; agentIds: string[] } | null }>();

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
const isProjectsAsked = ref(false);
const projects = ref<AgentProjectsData>();
const projectRefusal = ref<string>();
let projectRequest = 0;
const driverLine = computed(() =>
    [props.agent.sessionDriverLabel, props.agent.sessionModel]
        .filter((part) => part !== null && part !== "")
        .join(" · "),
);
const canEnd = computed(() => props.agent.status.actions.some((action) => action.type === "stop"));
const canRemove = computed(() => !canEnd.value && props.removal != null);
const isRemoveAsked = ref(false);
const isWorking = computed(() => props.agent.status.actions.some((action) => action.type === "interrupt"));

// The controls the arrows move between, in the order they show; a disabled End session is skipped.
const MENU_CONTROLS =
    "button[data-agent-model], button[data-agent-effort], [data-dispatch-journal], [data-dispatch-native]:not([disabled]), " +
    "[data-agent-projects-menu], [data-switch-driver], [data-end-session]:not([disabled]), [data-remove-chat]";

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

    if (!isEndAsked.value && !isRemoveAsked.value && !isSwitchAsked && !isProjectsAsked.value) {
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

function openProjects(reason?: string): void {
    isProjectsAsked.value = true;
    isOpen.value = false;
    projects.value = undefined;
    projectRefusal.value = reason;
    const request = ++projectRequest;

    load(chatAgentProjects, { agentId: props.agent.id }).then(
        (answer) => {
            if (request !== projectRequest) {
                return;
            }

            if (answer.status === "ok") {
                projects.value = answer.value;
            } else {
                projectRefusal.value = "Project choices are unavailable.";
            }
        },
        (error: Error) => {
            if (request === projectRequest && !(error instanceof LoaderCancelled)) {
                projectRefusal.value = "We could not load the projects.";
            }
        },
    );
}

function closeProjects(): void {
    projectRequest++;
    isProjectsAsked.value = false;
    anchor.value?.focus();
}

const isEndAsked = ref(false);
const sessionEnd = useSessionEnd();
const split = useChatSplit();
const TOOL_LOG_TYPE = "chat.agent-tool-log";
const isLogShown = computed(
    () => split.shown.value?.recordType === TOOL_LOG_TYPE && split.shown.value.recordKey === props.agent.id,
);

// The clock shows the agent's recent activity beside the chat, and hides it again while it is shown; the menu closes
// either way, as the narrowed chat moves its trigger.
function toggleLog(): void {
    isOpen.value = false;

    if (isLogShown.value) {
        split.close();

        return;
    }

    split.open({ recordType: TOOL_LOG_TYPE, recordKey: props.agent.id, label: "Recent activity" });
}

const TERMINAL_TYPE = "chat.agent-terminal";
const isTerminalShown = computed(
    () => split.shown.value?.recordType === TERMINAL_TYPE && split.shown.value.recordKey === props.agent.id,
);

// The terminal shows the commands the agent ran beside the chat, in the same place as its recent activity.
function toggleTerminal(): void {
    isOpen.value = false;

    if (isTerminalShown.value) {
        split.close();

        return;
    }

    split.open({ recordType: TERMINAL_TYPE, recordKey: props.agent.id, label: "Terminal" });
}

function askEnd(): void {
    isOpen.value = false;
    isEndAsked.value = true;
}

function askRemove(): void {
    isOpen.value = false;
    isRemoveAsked.value = true;
}

function closeRemove(): void {
    isRemoveAsked.value = false;
    anchor.value?.focus();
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
                <div class="flex items-center gap-2 border-b border-line py-2.5 pr-2 pl-3">
                    <DriverMark :driver="driverOf(agent) ?? ''" :size="16" />
                    <NameBlock tight>
                        <template #title
                            ><b class="font-medium">{{ agent.name }}</b></template
                        >
                        <template v-if="driverLine !== ''" #subline>
                            <span data-agent-driver-line>{{ driverLine }}</span>
                        </template>
                    </NameBlock>
                    <IconButton
                        icon="term"
                        label="Terminal"
                        :pressed="isTerminalShown"
                        data-terminal-button
                        @click="toggleTerminal"
                    />
                    <IconButton
                        icon="clock"
                        label="Recent activity"
                        :pressed="isLogShown"
                        data-tool-log-button
                        @click="toggleLog"
                    />
                </div>
                <AgentRunSettings :agent="agent" @chose="(setting, value) => emit('chose', setting, value)" />
                <template v-if="agent.canEditDispatch">
                    <div class="border-t border-line px-1.5 py-1" data-dispatch-settings>
                        <AgentDispatchSettings :agent="agent" />
                    </div>
                </template>
                <template v-if="agent.canEditProjects">
                    <div class="border-t border-line px-1.5 py-1">
                        <Button
                            variant="bare"
                            type="button"
                            class="flex w-full items-center gap-2 rounded-field px-1.5 py-1 text-left hover:bg-hover focus-visible:bg-hover"
                            aria-haspopup="dialog"
                            data-agent-projects-menu
                            @click="openProjects()"
                        >
                            <NameBlock tight>
                                <template #title>Projects</template>
                                <template #subline>The folders it works in</template>
                            </NameBlock>
                            <template v-if="agent.pendingRestart?.includes('projects')">
                                <span title="Restarting">
                                    <Spinner />
                                    <span class="sr-only">Restarting</span>
                                </span>
                            </template>
                            <Icon name="chevron" :size="14" class="text-text-3" />
                        </Button>
                    </div>
                </template>
                <div class="border-t border-line px-1.5 py-1">
                    <Button
                        variant="bare"
                        type="button"
                        class="flex w-full items-center gap-2 rounded-field px-1.5 py-1 text-left hover:bg-hover focus-visible:bg-hover"
                        aria-haspopup="dialog"
                        data-switch-driver
                        @click="switchDriver"
                    >
                        <NameBlock tight>
                            <template #title>Change provider or account</template>
                            <template #subline>Use a different sign-in or model</template>
                        </NameBlock>
                        <Icon name="chevron" :size="14" class="text-text-3" />
                    </Button>
                </div>
                <div class="border-t border-line px-1.5 py-1">
                    <template v-if="canRemove">
                        <Button
                            variant="bare"
                            type="button"
                            class="flex w-full items-center gap-2 rounded-field px-1.5 py-1 text-left text-body text-danger hover:bg-danger/10 focus-visible:bg-danger/10"
                            aria-haspopup="dialog"
                            data-remove-chat
                            @click="askRemove"
                        >
                            <Icon name="trash" :size="14" />
                            Remove chat
                        </Button>
                    </template>
                    <template v-else>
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
                    </template>
                </div>
            </div>
        </Popover>
        <template v-if="isProjectsAsked">
            <AgentProjectsDialog
                :agent="agent"
                :projects="projects"
                :return-focus="anchor ?? undefined"
                :refusal="projectRefusal"
                @close="closeProjects"
                @reopen="openProjects"
            />
        </template>
        <template v-if="isRemoveAsked && removal">
            <RemoveChatDialog :inbox-id="removal.inboxId" :agent-ids="removal.agentIds" @close="closeRemove" />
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
