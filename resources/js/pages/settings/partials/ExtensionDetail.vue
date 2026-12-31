<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onMounted, watch } from "vue";
import ActionForms from "@components/dialog/ActionForms.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { showToast } from "@shared/toasts";
import DomainSwitchToggle from "./DomainSwitchToggle.vue";
import ExtensionButtons from "./ExtensionButtons.vue";
import ExtensionFrame from "./ExtensionFrame.vue";
import ExtensionRun from "./ExtensionRun.vue";
import ExtensionUninstallRow from "./ExtensionUninstallRow.vue";
import UpdateButton from "./UpdateButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import type { ExtensionDetailData, ExtensionFetchData } from "@/generated/types/core";

/**
 * One installed extension: its switch, the way into it, its data and uninstalling it; while it is uninstalled or its
 * data deleted, that run in place of them. Once it is gone the list follows.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    detail: ExtensionDetailData;
    extensionFetch: ExtensionFetchData | null;
}>();

defineOptions({
    inheritAttrs: false,
});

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
    <ExtensionFrame :frame="detail.frame" data-extension-detail>
        <template v-if="detail.switch" #control>
            <span class="flex flex-none items-center gap-2 text-field text-text-2" data-extension-switch>
                {{ detail.switchWord }}
                <DomainSwitchToggle :domain-switch="detail.switch" />
            </span>
        </template>
        <template v-if="detail.run">
            <ActionForms :forms="actions.forms">
                <ExtensionRun :run="detail.run" :copy-label="detail.copyLabel" />
            </ActionForms>
        </template>
        <template v-else>
            <template v-if="detail.notice">
                <p class="m-0 mb-4 text-field whitespace-pre-line text-text-2" role="status">{{ detail.notice }}</p>
            </template>
            <template v-if="detail.isInstalled">
                <div class="mb-8 flex flex-wrap items-center gap-4">
                    <template v-if="detail.openHref">
                        <PrimaryButton size="large" :href="detail.openHref">{{ detail.openLabel }}</PrimaryButton>
                    </template>
                    <template v-if="detail.installedLine">
                        <p class="m-0 flex items-center gap-2 text-body text-text-2">
                            <Icon name="tick" :size="14" class="text-good" />
                            {{ detail.installedLine }}
                        </p>
                    </template>
                </div>
            </template>
            <div class="border-t border-line">
                <template v-if="detail.frame.version && (detail.lookNow || detail.update || detail.newLine)">
                    <div class="flex min-h-15 items-center gap-3 border-b border-line" data-extension-version>
                        <span class="min-w-0 flex-1">
                            <b class="block text-body font-medium text-text">{{ detail.frame.version }}</b>
                            <template v-if="detail.newLine">
                                <span class="block text-field text-text-2" role="status">{{ detail.newLine }}</span>
                            </template>
                        </span>
                        <template v-if="detail.lookNow">
                            <PageActionButton :action="detail.lookNow" is-outlined />
                        </template>
                        <template v-if="detail.update">
                            <UpdateButton :update="detail.update" :extension-fetch="extensionFetch" />
                        </template>
                    </div>
                </template>
                <template v-if="setup">
                    <div class="flex min-h-15 items-center gap-3 border-b border-line" data-extension-setup-row>
                        <span class="min-w-0 flex-1">
                            <b class="block text-body font-medium text-text">{{ setup.name }}</b>
                            <span class="block text-field text-text-3">{{ setup.line }}</span>
                        </span>
                        <SecondaryButton :href="setup.href">{{ setup.buttonLabel }}</SecondaryButton>
                    </div>
                </template>
                <div class="flex min-h-15 items-center gap-3 border-b border-line">
                    <span class="min-w-0 flex-1">
                        <b class="block text-body font-medium text-text">{{ detail.dataTitle }}</b>
                        <span class="block text-field text-text-3">{{ detail.dataLine }}</span>
                    </span>
                    <template v-if="!detail.isInstalled">
                        <ExtensionButtons :actions="actions" reloads="detail" />
                    </template>
                </div>
                <template v-if="detail.isInstalled && actions.buttons.length">
                    <ActionForms :forms="actions.forms">
                        <template v-for="button in actions.buttons" :key="button.key ?? button.label">
                            <ExtensionUninstallRow
                                :name="detail.uninstallName"
                                :line="detail.uninstallLine"
                                :action="button"
                            />
                        </template>
                    </ActionForms>
                </template>
            </div>
        </template>
    </ExtensionFrame>
</template>
