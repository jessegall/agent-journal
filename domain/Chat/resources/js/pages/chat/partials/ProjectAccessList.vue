<script setup lang="ts">
import SegmentedControl from "@library/SegmentedControl";
import Toggle from "@library/Toggle";
import { computed } from "vue";

/**
 * A contained agent's access to each of the owner's projects: a switch per project, read only or with writes when it
 * is on, and one switch for all of them. Off is a project with no entry; an empty list shows that there is none.
 */
const props = defineProps<{
    projects: readonly { id: string; label: string }[];
    disabled?: boolean;
}>();
const access = defineModel<Record<string, "read_only" | "writable">>({ required: true });

const writeChoices = [
    { value: "read_only", label: "Read only" },
    { value: "writable", label: "Writes" },
] as const;

const onCount = computed(() => props.projects.filter((project) => project.id in access.value).length);
const isEveryOn = computed(() => props.projects.length > 0 && onCount.value === props.projects.length);

function switchProject(id: string, isOn: boolean): void {
    const next = { ...access.value };

    if (isOn) {
        next[id] = next[id] ?? "read_only";
    } else {
        delete next[id];
    }

    access.value = next;
}

function switchEvery(isOn: boolean): void {
    access.value = isOn
        ? Object.fromEntries(props.projects.map((project) => [project.id, access.value[project.id] ?? "read_only"]))
        : {};
}

function chooseWrites(id: string, choice: "read_only" | "writable"): void {
    access.value = { ...access.value, [id]: choice };
}
</script>

<template>
    <div class="space-y-1.5" data-project-access>
        <p v-if="projects.length === 0" class="text-small text-text-3" data-no-projects>There is no project yet.</p>
        <template v-else>
            <div class="flex items-center justify-between gap-3" data-every-project>
                <span
                    >All projects <small class="text-text-3">{{ onCount }} of {{ projects.length }} on</small></span
                >
                <Toggle
                    label="All projects"
                    :disabled="disabled"
                    :model-value="isEveryOn"
                    @update:model-value="switchEvery"
                />
            </div>
            <div
                v-for="project in projects"
                :key="project.id"
                class="flex items-center justify-between gap-3"
                :data-project-row="project.id"
            >
                <span class="min-w-0 truncate">{{ project.label }}</span>
                <div class="flex items-center gap-2">
                    <SegmentedControl
                        v-if="project.id in access"
                        :label="`What ${project.label} allows`"
                        :items="writeChoices"
                        :disabled="disabled"
                        :model-value="access[project.id]"
                        @update:model-value="(choice) => chooseWrites(project.id, choice)"
                    />
                    <Toggle
                        :label="project.label"
                        :disabled="disabled"
                        :model-value="project.id in access"
                        @update:model-value="(isOn) => switchProject(project.id, isOn)"
                    />
                </div>
            </div>
        </template>
    </div>
</template>
