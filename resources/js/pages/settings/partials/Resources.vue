<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SwitchLine from "@components/form/SwitchLine.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { apply } from "@/routes/settings/resources";
import type { ResourcesData } from "@/generated/types/core";
import ResourceBar, { type ResourcePart } from "./ResourceBar.vue";
import ResourceRestartDialog from "./ResourceRestartDialog.vue";
import ResourceSlider from "./ResourceSlider.vue";
import {
    countsOf,
    divisionOf,
    gigabytes,
    megabytesIn,
    numbersBetween,
    stopsBetween,
    wholeNumberIn,
} from "./resourceDivision";

/**
 * The Resources section: sliders for how much of the computer the journal, its agents and their commands may use. The
 * division and the calculated values follow a slider while it moves; Apply shows once something changed. A number past
 * what is advised is a warning and never refused. The other settings of the section follow below, above Apply.
 */

// ----------[ Types ]----------

type Choices = {
    total: number | null;
    agentMemory: number | null;
    agents: number | null;
    commands: number | null;
    shortCommands: number | null;
    waitsForMemory: boolean;
    waitsForProcessor: boolean;
};

// ----------[ Setup ]----------

const props = defineProps<{
    resources: ResourcesData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const isAsking = ref(false);
const form = useForm<Choices>(storedChoices());

// ----------[ Computed ]----------

const agentsShare = computed(() => props.resources.agents);
const commandsShare = computed(() => props.resources.commands);
const shortShare = computed(() => props.resources.shortCommands);

const total = computed(() => form.total ?? props.resources.calculated);
const division = computed(() => divisionOf(total.value, props.resources.divisions));
const agentMemory = computed(() => form.agentMemory ?? division.value.agents);
const counts = computed(() => countsOf(agentMemory.value, props.resources.counts));
const shortCommands = computed(() => (form.commands ?? counts.value.commands) * props.resources.shortPerLong);

const totalStops = computed(() => {
    const { least, most } = props.resources.total;

    return stopsBetween(least, most, [props.resources.calculated, props.resources.current]);
});

const agentMemoryStops = computed(() =>
    stopsBetween(Math.min(props.resources.agentMemory.least, division.value.agents), division.value.agents),
);

const isTight = computed(() => {
    const { comfortable } = props.resources;

    return comfortable !== null && total.value > comfortable;
});

const coresNote = computed(() =>
    translate("core.frontend.pages.settings.resources.cores_per_agent", {
        count: props.resources.containerCores,
        cores: props.resources.cores,
    }),
);

const restartsDocker = computed(() => props.resources.canResizeDocker && total.value !== props.resources.current);

const parts = computed<ResourcePart[]>(() => [
    {
        key: "journal",
        label: translate("core.frontend.pages.settings.resources.journal"),
        size: division.value.services,
        inUse: props.resources.servicesInUse,
    },
    {
        key: "agents",
        label: translate("core.frontend.pages.settings.resources.agents_and_commands"),
        size: Math.min(agentMemory.value, total.value - division.value.services),
        inUse: props.resources.agentsInUse,
    },
    {
        key: "free",
        label: translate("core.frontend.pages.settings.resources.free"),
        size: Math.max(0, total.value - division.value.services - agentMemory.value),
        inUse: null,
    },
    {
        key: "others",
        label: props.resources.isServer
            ? translate("core.frontend.pages.settings.resources.system")
            : translate("core.frontend.pages.settings.resources.your_programs"),
        size: Math.max(0, props.resources.computer - total.value),
        inUse: null,
        isShort: isTight.value,
    },
]);

// ----------[ Watchers ]----------

watch(() => props.resources, showStored);

// ----------[ Methods ]----------

function storedChoices(): Choices {
    const { total, agentMemory, agents, commands, shortCommands, current, calculated } = props.resources;
    const given = current === calculated ? null : current;

    return {
        total: total.chosen ?? given,
        agentMemory: agentMemory.chosen,
        agents: agents.chosen,
        commands: commands.chosen,
        shortCommands: shortCommands.chosen,
        waitsForMemory: props.resources.waitsForMemory,
        waitsForProcessor: props.resources.waitsForProcessor,
    };
}

function showStored(): void {
    if (form.isDirty && !form.wasSuccessful) return;

    form.defaults(storedChoices());
    form.reset();
}

function cancel(): void {
    form.reset();
}

function applyChoices(): void {
    if (restartsDocker.value) {
        isAsking.value = true;
    } else {
        send();
    }
}

function send(): void {
    isAsking.value = false;
    form.post(apply.url(), { preserveScroll: true, preserveState: true });
}

function readTotal(text: string): number | null {
    const typed = megabytesIn(text);

    return typed === null ? null : Math.min(typed, props.resources.computer);
}

function writeAmount(value: number): string {
    return gigabytes(value, true);
}

function writeTotal(value: number): string {
    return translate("core.frontend.pages.settings.resources.of_computer", {
        amount: gigabytes(value, true),
        machine: gigabytes(props.resources.computer, true),
    });
}

function writeWhole(value: number): string {
    return translate("core.frontend.pages.settings.resources.gigabytes", { amount: gigabytes(value, true) });
}

function writeMemory(value: number): string {
    return translate("core.frontend.pages.settings.resources.gigabytes", { amount: gigabytes(value) });
}
</script>

<template>
    <div class="contents" data-resources>
        <div class="flex flex-col gap-8 pt-6 pb-2">
            <section>
                <h3 class="mb-1.5 px-settings text-[13px] font-semibold text-text">
                    {{ translate("core.frontend.pages.settings.resources.memory") }}
                </h3>
                <div class="px-settings-item">
                    <ResourceSlider
                        v-model="form.total"
                        :label="translate('core.frontend.pages.settings.resources.total')"
                        :stops="totalStops"
                        :calculated="resources.calculated"
                        :scale="[0, resources.computer]"
                        :warn-from="resources.comfortable"
                        :write="writeTotal"
                        :write-calculated="writeWhole"
                        :write-number="writeAmount"
                        :read="readTotal"
                        :disabled="form.processing"
                    />
                    <ResourceBar :parts="parts" />
                    <ResourceSlider
                        v-model="form.agentMemory"
                        class="mt-3.5"
                        :label="translate('core.frontend.pages.settings.resources.agents_and_commands')"
                        :note="coresNote"
                        :stops="agentMemoryStops"
                        :calculated="division.agents"
                        :write="writeMemory"
                        :write-calculated="writeMemory"
                        :write-number="writeAmount"
                        :read="megabytesIn"
                        :disabled="form.processing"
                    />
                </div>
            </section>
            <section>
                <h3 class="mb-1.5 px-settings text-[13px] font-semibold text-text">
                    {{ translate("core.frontend.pages.settings.resources.at_once") }}
                </h3>
                <div class="grid grid-cols-1 gap-x-10 px-settings-item @2xl/page:grid-cols-2">
                    <ResourceSlider
                        v-model="form.agents"
                        :label="translate('core.frontend.pages.settings.resources.working_agents')"
                        :note="translate('core.frontend.pages.settings.resources.working_agents_note')"
                        :stops="numbersBetween(agentsShare.least, agentsShare.most)"
                        ends-without-limit
                        :calculated="counts.agents"
                        :write="String"
                        :write-calculated="String"
                        :write-number="String"
                        :read="wholeNumberIn"
                        :disabled="form.processing"
                    />
                    <ResourceSlider
                        v-model="form.commands"
                        :label="translate('core.frontend.pages.settings.resources.commands')"
                        :stops="numbersBetween(commandsShare.least, commandsShare.most)"
                        :calculated="counts.commands"
                        :write="String"
                        :write-calculated="String"
                        :write-number="String"
                        :read="wholeNumberIn"
                        :disabled="form.processing"
                    />
                    <ResourceSlider
                        v-model="form.shortCommands"
                        class="@2xl/page:col-start-2"
                        :label="translate('core.frontend.pages.settings.resources.short_commands')"
                        :note="translate('core.frontend.pages.settings.resources.short_commands_note')"
                        :stops="numbersBetween(shortShare.least, shortShare.most)"
                        :calculated="shortCommands"
                        :write="String"
                        :write-calculated="String"
                        :write-number="String"
                        :read="wholeNumberIn"
                        :disabled="form.processing"
                    />
                    <div class="@2xl/page:col-start-2" data-resources-wait>
                        <SwitchLine
                            v-model="form.waitsForMemory"
                            :label="translate('core.frontend.pages.settings.resources.wait_for_memory')"
                            :disabled="form.processing"
                        />
                        <template v-if="!form.waitsForMemory">
                            <p class="px-2 text-small text-tone-warn" role="status">
                                {{ translate("core.frontend.pages.settings.resources.wait_for_memory_off") }}
                            </p>
                        </template>
                        <SwitchLine
                            v-model="form.waitsForProcessor"
                            :label="translate('core.frontend.pages.settings.resources.wait_for_processor')"
                            :disabled="form.processing"
                        />
                    </div>
                </div>
            </section>
        </div>
        <template v-if="form.isDirty">
            <div class="sticky bottom-0 order-last mt-auto border-t border-line bg-bg-2" data-resources-apply>
                <div class="flex min-h-13 items-center gap-2 px-settings py-2 text-small text-text-2">
                    <div class="flex min-w-0 flex-1 flex-wrap items-center gap-x-4.5 gap-y-0.5">
                        <template v-if="restartsDocker">
                            <span class="inline-flex items-center gap-1.5" data-resources-restart>
                                <Icon name="refresh" :size="14" class="text-text-3" />
                                {{ translate("core.frontend.pages.settings.resources.restart.note") }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <Icon name="agents" :size="14" class="text-text-3" />
                                {{ translate("core.frontend.pages.settings.resources.restart.note_agents") }}
                            </span>
                        </template>
                    </div>
                    <SecondaryButton size="small" :disabled="form.processing" @click="cancel">
                        {{ translate("core.frontend.words.cancel") }}
                    </SecondaryButton>
                    <PrimaryButton size="small" :disabled="form.processing" @click="applyChoices">
                        {{ translate("core.frontend.pages.settings.resources.apply") }}
                    </PrimaryButton>
                </div>
            </div>
        </template>
        <ResourceRestartDialog
            :open="isAsking"
            :memory="{ from: resources.current, to: total }"
            :projects="resources.projects"
            @close="isAsking = false"
            @confirm="send"
        />
    </div>
</template>
