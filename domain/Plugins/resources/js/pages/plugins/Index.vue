<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import CenteredState from "@components/layout/CenteredState.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Icon from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import ListGroup from "@components/list/ListGroup.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { PluginsIndexPage } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginOffers from "../../components/PluginOffers.vue";
import PluginPage from "../../components/PluginPage.vue";
import PluginRefusal from "../../components/PluginRefusal.vue";
import { usePluginRefusal } from "../../composables/pluginRefusal";

/**
 * The plugins of the journal: those that need the owner first, each with its release, projects and last check. Someone
 * who does not own the journal reads who does.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<PluginsIndexPage>>();

const COLUMNS =
    "grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 px-4 @min-[860px]:grid-cols-[minmax(0,1fr)_110px_130px_170px_120px_16px] @min-[860px]:px-6";

// ----------[ Composables ]----------

const refusal = usePluginRefusal();

// ----------[ Computed ]----------

const view = computed(() => {
    if (!props.isOwner) return "closed";

    return props.groups.length === 0 ? "empty" : "list";
});
</script>

<template>
    <PluginPage>
        <template #bar>
            <PageHeader :title="title">
                <template #actions>
                    <template v-if="isOwner">
                        <PrimaryButton :href="addHref">
                            <Icon name="plus" :size="14" />
                            {{ translate("plugins.frontend.index.add") }}
                        </PrimaryButton>
                    </template>
                </template>
            </PageHeader>
        </template>
        <PluginRefusal :refusal="refusal" />
        <SwitchCase :value="view">
            <template #closed>
                <div class="flex flex-1 flex-col items-center justify-center gap-3 p-6 text-center" data-plugins-closed>
                    <IconTile icon="lock" />
                    <p class="m-0 font-semibold text-text">{{ translate("plugins.frontend.index.owners_only") }}</p>
                    <p class="m-0 text-field text-text-3">
                        {{ translate("plugins.frontend.index.owner", { name: ownerName }) }}
                    </p>
                </div>
            </template>
            <template #empty>
                <div class="flex flex-1 flex-col items-center justify-center gap-3 p-4" data-plugins-empty>
                    <IconTile icon="plug" />
                    <p class="m-0 font-semibold text-text">{{ translate("plugins.frontend.index.none") }}</p>
                    <PrimaryButton :href="addHref">{{ translate("plugins.frontend.index.add") }}</PrimaryButton>
                    <template v-if="included.length > 0">
                        <div class="mt-6 w-full max-w-130 rounded-card border border-border-2 px-3.5 py-1">
                            <PluginOffers :offers="included" :stage-href="stageHref" />
                        </div>
                    </template>
                </div>
            </template>
            <template #list>
                <div
                    class="h-9 border-b border-line text-small text-text-3 @max-[860px]:hidden!"
                    :class="COLUMNS"
                    aria-hidden="true"
                >
                    <span>{{ translate("plugins.frontend.index.plugin") }}</span>
                    <span>{{ translate("plugins.frontend.index.release") }}</span>
                    <span>{{ translate("plugins.frontend.index.projects") }}</span>
                    <span>{{ translate("plugins.frontend.index.last_check") }}</span>
                </div>
                <section v-for="group in groups" :key="group.label" :aria-label="group.label">
                    <ListGroup :label="group.label" :count="group.plugins.length" class="@min-[860px]:px-6" />
                    <PluginRow v-for="plugin in group.plugins" :key="plugin.id" :plugin="plugin" :class="COLUMNS" />
                </section>
            </template>
        </SwitchCase>
    </PluginPage>
</template>
