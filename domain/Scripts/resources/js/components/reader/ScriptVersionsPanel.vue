<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ScriptVersionText from "./ScriptVersionText.vue";
import type { ScriptVersionData, ScriptVersionsPanelData } from "@generated/types/scripts";
import { translate } from "@shared/translate";

/**
 * The editor's Versions tab: every version of the script, newest first, each opened to read with the lines it changed
 * marked, and Turn back to this, which saves it again as the newest.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    versions: ScriptVersionsPanelData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const openNumber = ref<number | null>(null);
const isTurningBack = ref(false);

// ----------[ Methods ]----------

function toggle(version: ScriptVersionData): void {
    openNumber.value = openNumber.value === version.number ? null : version.number;
}

function turnBack(version: ScriptVersionData): void {
    isTurningBack.value = true;
    router.post(
        props.versions.updateHref,
        { source: version.source, baseSource: props.versions.currentSource },
        { preserveScroll: true, onFinish: () => (isTurningBack.value = false) },
    );
}
</script>

<template>
    <section class="flex min-h-0 flex-1 flex-col overflow-y-auto" data-script-versions>
        <header class="border-b border-line px-4 py-3">
            <h3 class="truncate text-body font-semibold">{{ versions.title }}</h3>
        </header>
        <template v-for="version in versions.versions" :key="version.number">
            <ScriptVersionText
                :version="version"
                :is-open="openNumber === version.number"
                :title="translate('scripts.frontend.versions_panel.version', { number: version.number })"
                :current-label="versions.currentLabel"
                @toggle="toggle(version)"
            >
                <template v-if="!version.isCurrent">
                    <SecondaryButton
                        size="small"
                        :pending="isTurningBack"
                        data-script-turn-back
                        @click="turnBack(version)"
                    >
                        {{ versions.turnBackLabel }}
                    </SecondaryButton>
                </template>
            </ScriptVersionText>
        </template>
    </section>
</template>
