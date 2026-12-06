<script setup lang="ts">
import NameBlock from "@components/Text/NameBlock.vue";
import Button from "@components/button/Button.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Icon from "@components/icon/Icon.vue";
import IconButton from "@components/button/IconButton.vue";
import Popover from "@components/menu/Popover.vue";
import Spinner from "@components/feedback/Spinner.vue";
import { load, LoaderCancelled } from "@shared/loaders";
import { chatAgentProjects } from "../../../chatLoaders";
import type { AgentOptionData, AgentProjectsData, ChatPanelData, ChatData } from "@generated/types/chat";
import { computed, nextTick, ref, useTemplateRef, watch } from "vue";
import AgentDispatchSettings from "./AgentDispatchSettings.vue";
import AgentProjectsDialog from "./AgentProjectsDialog.vue";
import AgentRunSettings from "@components/agents/AgentRunSettings.vue";
import RenameDialog from "@components/dialog/RenameDialog.vue";
import { rename as renameAgent } from "@/routes/agents";
import RemoveChatDialog from "./RemoveChatDialog.vue";
import StopConfirmation from "./StopConfirmation.vue";
import { router, usePage } from "@inertiajs/vue3";
import { agentActivity, agentTerminal, show as chatPage } from "@generated/routes/chat";
import { useSessionEnd } from "../../../composables/useSessionEnd";
import { driverOf } from "../../../sessionStyles";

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
const isProjectsRequested = ref(false);
const projects = ref<AgentProjectsData>();
const projectRefusal = ref<string>();
let projectRequest = 0;
const driverLine = computed(() =>
    [props.agent.sessionDriverLabel, props.agent.sessionModel]
        .filter((detail) => detail !== null && detail !== "")
        .join(" · "),
);
const canEnd = computed(() => props.agent.status.actions.some((action) => action.type === "stop"));
const canRemove = computed(() => !canEnd.value && props.removal != null);
const isRemoveRequested = ref(false);
const isRenameRequested = ref(false);
const isWorking = computed(() => props.agent.status.actions.some((action) => action.type === "interrupt"));

// The controls the arrows move between, in the order they show; a disabled End session is skipped.
const MENU_CONTROLS =
    "button[data-agent-model], button[data-agent-effort], [data-dispatch-journal], [data-dispatch-native]:not([disabled]), " +
    "[data-agent-projects-menu], [data-switch-driver], [data-end-session]:not([disabled]), [data-remove-chat]";

function focusableElements(): HTMLElement[] {
    return [...(controls.value?.querySelectorAll<HTMLElement>(MENU_CONTROLS) ?? [])];
}

// Opening puts the focus on Model, the first control; closing gives it back to the name, unless a dialog took it.
let isSwitchRequested = false;

watch(isOpen, async (open) => {
    await nextTick();

    if (open) {
        focusableElements()[0]?.focus();

        return;
    }

    if (!isEndRequested.value && !isRemoveRequested.value && !isSwitchRequested && !isProjectsRequested.value && !isRenameRequested.value) {
        anchor.value?.focus();
    }

    isSwitchRequested = false;
});

// Up and Down move between the menu's controls; a select that uses them for its own list keeps them.
function move(event: KeyboardEvent): void {
    if ((event.key !== "ArrowDown" && event.key !== "ArrowUp") || event.defaultPrevented) {
        return;
    }

    const items = focusableElements();
    const at = items.indexOf(document.activeElement as HTMLElement);
    const step = event.key === "ArrowDown" ? 1 : -1;
    event.preventDefault();
    items[Math.max(0, Math.min(items.length - 1, at + step))]?.focus();
}

function requestRename(): void {
    isRenameRequested.value = true;
    isOpen.value = false;
}

function switchDriver(): void {
    isSwitchRequested = true;
    isOpen.value = false;
    emit("switchDriver");
}

function openProjects(reason?: string): void {
    isProjectsRequested.value = true;
    isOpen.value = false;
    projects.value = undefined;
    projectRefusal.value = reason;
    const request = ++projectRequest;

    load(chatAgentProjects, { agentId: props.agent.id }).then(
        (reply) => {
            if (request !== projectRequest) {
                return;
            }

            if (reply.status === "ok") {
                projects.value = reply.value;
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
    isProjectsRequested.value = false;
    anchor.value?.focus();
}

const isEndRequested = ref(false);
const sessionEnd = useSessionEnd();
// The terminal and the recent activity are child pages of the chat at their own addresses: the menu visits one, and
// visits the chat itself to hide the one shown.
const page = usePage<{ panel?: ChatPanelData; chat?: ChatData }>();
const shownPanel = computed(() => (page.props.panel?.agentId === props.agent.id ? page.props.panel.key : null));
const isLogShown = computed(() => shownPanel.value === "activity");
const isTerminalShown = computed(() => shownPanel.value === "terminal");

function visitPanel(isShown: boolean, address: typeof agentTerminal): void {
    isOpen.value = false;
    const inboxId = page.props.chat?.selectedInboxId;
    if (inboxId === undefined) return;

    router.visit(isShown ? chatPage(inboxId) : address({ chat: inboxId, agent: props.agent.id }), { preserveScroll: true });
}

function toggleLog(): void {
    visitPanel(isLogShown.value, agentActivity);
}

function toggleTerminal(): void {
    visitPanel(isTerminalShown.value, agentTerminal);
}

function requestEnd(): void {
    isOpen.value = false;
    isEndRequested.value = true;
}

function requestRemove(): void {
    isOpen.value = false;
    isRemoveRequested.value = true;
}

function closeRemove(): void {
    isRemoveRequested.value = false;
    anchor.value?.focus();
}

function closeEnd(): void {
    isEndRequested.value = false;
    sessionEnd.refusal.value = null;
    anchor.value?.focus();
}

// An end that went through closes the dialog and hands the focus to the chat's composer; a refused one stays open.
function endSession(): void {
    sessionEnd.end(props.agent, () => {
        if (sessionEnd.refusal.value === null) {
            isEndRequested.value = false;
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
            side="above"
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
                    <IconButton v-if="agent.canEditDispatch" icon="pencil" label="Rename agent" @click="requestRename" />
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
                            @click="requestRemove"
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
                            @click="requestEnd"
                        >
                            <Icon name="power" :size="14" />
                            End session
                        </Button>
                    </template>
                </div>
            </div>
        </Popover>
        <template v-if="isProjectsRequested">
            <AgentProjectsDialog
                :agent="agent"
                :projects="projects"
                :return-focus="anchor ?? undefined"
                :refusal="projectRefusal"
                @close="closeProjects"
                @reopen="openProjects"
            />
        </template>
        <RenameDialog v-if="isRenameRequested" :open="true" title="Rename agent" :name="agent.name"
            :url="renameAgent.url(agent.id)" :maximum="80" @close="isRenameRequested = false" />
        <template v-if="isRemoveRequested && removal">
            <RemoveChatDialog :inbox-id="removal.inboxId" :agent-ids="removal.agentIds" @close="closeRemove" />
        </template>
        <template v-if="isEndRequested">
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
