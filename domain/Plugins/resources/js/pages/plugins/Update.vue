<script setup lang="ts">
import { computed } from "vue";
import { useForm } from "@inertiajs/vue3";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import SectionLine from "@components/list/SectionLine.vue";
import type { PluginUpdatePage } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginBand from "../../components/PluginBand.vue";
import PluginBar from "../../components/PluginBar.vue";
import PluginChanges from "../../components/PluginChanges.vue";
import PluginColumns from "../../components/PluginColumns.vue";
import PluginDetails from "../../components/PluginDetails.vue";
import PluginPage from "../../components/PluginPage.vue";
import PluginRefusal from "../../components/PluginRefusal.vue";
import PluginSection from "../../components/PluginSection.vue";
import PluginTop from "../../components/PluginTop.vue";
import PluginUpdateProjects from "../../components/PluginUpdateProjects.vue";
import { usePluginRefusal } from "../../composables/pluginRefusal";

/**
 * An update of one project to another release: what changes, what stands in the way, and the button that applies it.
 */

// ----------[ Setup ]----------

const props = defineProps<PluginUpdatePage>();

// ----------[ State ]----------

const update = useForm({});
const clearing = useForm({});

// ----------[ Composables ]----------

const refusal = usePluginRefusal();

// ----------[ Computed ]----------

const back = computed(() => props.breadcrumbs.at(-1)?.href);

// ----------[ Methods ]----------

function apply(): void {
    const { href, digest, seenRevision } = props.update.form;

    update.transform(() => ({ digest, seenRevision })).post(href, { preserveScroll: true });
}

function clear(setting: string): void {
    const { settingsHref, seenRevision } = props.update.form;

    clearing
        .transform(() => ({ cleared: setting, seenRevision }))
        .post(settingsHref, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <PluginPage>
        <template #bar>
            <PluginBar :steps="breadcrumbs" :title="title">
                <GhostButton :href="back">{{ translate("core.frontend.words.cancel") }}</GhostButton>
                <PrimaryButton
                    :pending="update.processing"
                    :disabled="!props.update.form.isReady"
                    data-plugin-update
                    @click="apply"
                >
                    {{
                        translate(
                            props.update.form.isApproving
                                ? "plugins.frontend.update.approve"
                                : "plugins.frontend.update.apply",
                        )
                    }}
                </PrimaryButton>
            </PluginBar>
        </template>
        <PluginTop :title="title" :meta="props.update.meta">
            <template #title>
                <span class="flex flex-wrap items-center gap-2.5" data-plugin-versions>
                    <span class="text-text-3">{{ props.update.from }}</span>
                    <Icon name="arrow" :size="16" class="text-text-4" />
                    {{ props.update.to }}
                </span>
            </template>
        </PluginTop>
        <PluginRefusal :refusal="refusal ?? props.update.block" />
        <div class="flex flex-col gap-2 px-4 pb-4.5 empty:hidden @min-[700px]:px-6">
            <template v-for="setting in props.update.form.misfits" :key="setting">
                <PluginBand
                    icon="alert"
                    tone="danger"
                    :title="translate('plugins.frontend.update.misfit', { setting, version: props.update.to })"
                >
                    <SecondaryButton :pending="clearing.processing" data-plugin-clear @click="clear(setting)">
                        {{ translate("plugins.frontend.update.clear") }}
                    </SecondaryButton>
                </PluginBand>
            </template>
        </div>
        <PluginColumns has-line>
            <template #main><PluginChanges :changes="props.update.changes" /></template>
            <template #side>
                <template v-if="props.update.projects.length > 0">
                    <PluginUpdateProjects :projects="props.update.projects" />
                </template>
                <PluginSection :title="translate('plugins.frontend.update.after')">
                    <ul>
                        <SectionLine
                            icon="reset"
                            :name="translate('plugins.frontend.update.restore', { version: props.update.from })"
                            :line="translate('plugins.frontend.update.stays_possible')"
                        />
                    </ul>
                </PluginSection>
                <PluginDetails :details="props.update.details" />
            </template>
        </PluginColumns>
    </PluginPage>
</template>
