<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onMounted, ref, watch } from "vue";
import ActionForms from "@components/dialog/ActionForms.vue";
import { showToast } from "@shared/toasts";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ExtensionAdds from "./ExtensionAdds.vue";
import ExtensionButtons from "./ExtensionButtons.vue";
import ExtensionRun from "./ExtensionRun.vue";
import type { ExtensionDetailData } from "@/generated/types/core";

/**
 * One extension's version that runs, what it adds, which unfolds in place, and its data; while it is uninstalled or its
 * data deleted, that run in place of them. Once it is gone the list follows.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    detail: ExtensionDetailData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const isShown = ref(false);

// ----------[ Computed ]----------

const setup = computed(() => props.detail.setup);
const actions = computed(() => props.detail.actions);

// ----------[ Watchers ]----------

watch(() => props.detail.run, leaveWhenGone);

// ----------[ Lifecycle ]----------

onMounted(leaveWhenGone);

// ----------[ Methods ]----------

/** Goes to the list once a removal the user watched has ended; the mark outlives the reload onto the new journal. */
function leaveWhenGone(): void {
    const mark = `extension-removal:${window.location.pathname}`;

    if (props.detail.run) {
        sessionStorage.setItem(mark, "watched");

        return;
    }

    if (sessionStorage.getItem(mark) === null) return;

    sessionStorage.removeItem(mark);

    if (props.detail.isInstalled) return;

    if (props.detail.goneNotice) showToast(props.detail.goneNotice, "info");

    router.visit(props.detail.listHref);
}
</script>

<template>
    <div class="max-w-225 px-settings pt-6 pb-8" data-extension-detail>
        <template v-if="detail.run">
            <ActionForms :forms="actions.forms">
                <ExtensionRun :run="detail.run" :close-href="detail.listHref" :copy-label="detail.copyLabel" />
            </ActionForms>
        </template>
        <template v-else>
            <template v-if="detail.notice">
                <p class="m-0 mb-4 text-field text-text-2" role="status">{{ detail.notice }}</p>
            </template>
            <template v-if="setup">
                <h3 class="m-0 mb-2 text-body font-semibold text-text">{{ setup.heading }}</h3>
                <div class="mb-8 flex min-h-15 items-center gap-3 border-y border-line" data-extension-setup-row>
                    <span class="min-w-0 flex-1">
                        <b class="block text-body font-medium text-text">{{ setup.name }}</b>
                        <span class="block text-field text-text-3">{{ setup.line }}</span>
                    </span>
                    <SecondaryButton :href="setup.href">{{ setup.buttonLabel }}</SecondaryButton>
                </div>
            </template>
            <h3 class="m-0 mb-2 text-body font-semibold text-text">{{ detail.versionTitle }}</h3>
            <div class="border-t border-line">
                <template v-if="detail.version">
                    <div class="flex min-h-15 flex-col justify-center border-b border-line">
                        <b class="text-body font-medium text-text">{{ detail.version }}</b>
                        <span class="text-field text-text-3">{{ detail.from }}</span>
                    </div>
                </template>
                <div class="flex min-h-15 items-center gap-3 border-b border-line">
                    <span class="min-w-0 flex-1">
                        <b class="block text-body font-medium text-text">{{ detail.addsLabel }}</b>
                        <span class="block text-field text-text-3">{{ detail.addsSummary }}</span>
                    </span>
                    <SecondaryButton :aria-expanded="isShown" @click="isShown = !isShown">
                        {{ isShown ? detail.hideLabel : detail.showLabel }}
                    </SecondaryButton>
                </div>
            </div>
            <template v-if="isShown">
                <ExtensionAdds class="border-t-0 pl-4" :adds="detail.adds" />
            </template>
            <h3 class="m-0 mt-8 mb-2 text-body font-semibold text-text">{{ detail.dataTitle }}</h3>
            <div class="border-t border-line">
                <div class="flex min-h-15 items-center gap-3 border-b border-line">
                    <span class="min-w-0 flex-1">
                        <b class="block text-body font-medium text-text">{{ detail.dataLine }}</b>
                        <span class="block text-field text-text-3">{{ detail.sizeLine }}</span>
                    </span>
                    <template v-if="!detail.isInstalled">
                        <ExtensionButtons :actions="actions" reloads="detail" />
                    </template>
                </div>
                <template v-if="detail.isInstalled && actions.buttons.length">
                    <div class="flex min-h-15 items-center gap-3 border-b border-line">
                        <span class="min-w-0 flex-1">
                            <b class="block text-body font-medium text-text">{{ detail.uninstallName }}</b>
                            <span class="block text-field text-text-3">{{ detail.uninstallLine }}</span>
                        </span>
                        <ExtensionButtons :actions="actions" reloads="detail" />
                    </div>
                </template>
            </div>
        </template>
    </div>
</template>
