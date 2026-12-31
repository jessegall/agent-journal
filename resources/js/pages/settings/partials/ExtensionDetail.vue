<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onMounted, watch } from "vue";
import ActionForms from "@components/dialog/ActionForms.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SettingsContent from "@components/settings/SettingsContent.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import { showToast } from "@shared/toasts";
import DomainSwitchToggle from "./DomainSwitchToggle.vue";
import ExtensionButtons from "./ExtensionButtons.vue";
import ExtensionFrame from "./ExtensionFrame.vue";
import ExtensionOpening from "./ExtensionOpening.vue";
import ExtensionRun from "./ExtensionRun.vue";
import ExtensionUninstallRow from "./ExtensionUninstallRow.vue";
import UpdateButton from "./UpdateButton.vue";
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
                <SettingsContent is-tight>
                    <p v-text="detail.notice" class="m-0 text-field whitespace-pre-line text-text-2" role="status" />
                </SettingsContent>
            </template>
            <template v-if="detail.isInstalled && (detail.openHref || detail.installedLine)">
                <ExtensionOpening :detail="detail" />
            </template>
            <template v-if="detail.frame.version && (detail.lookNow || detail.update || detail.newLine)">
                <SettingsItem :title="detail.frame.version" :line="detail.newLine" data-extension-version>
                    <template v-if="detail.lookNow">
                        <PageActionButton :action="detail.lookNow" is-outlined />
                    </template>
                    <template v-if="detail.update">
                        <UpdateButton :update="detail.update" :extension-fetch="extensionFetch" />
                    </template>
                </SettingsItem>
            </template>
            <template v-if="setup">
                <SettingsItem :title="setup.name" :line="setup.line" data-extension-setup-row>
                    <SecondaryButton size="small" :href="setup.href">{{ setup.buttonLabel }}</SecondaryButton>
                </SettingsItem>
            </template>
            <SettingsItem :title="detail.dataTitle" :line="detail.dataLine">
                <template v-if="!detail.isInstalled" #default>
                    <ExtensionButtons :actions="actions" reloads="detail" />
                </template>
            </SettingsItem>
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
        </template>
    </ExtensionFrame>
</template>
