<script setup lang="ts">
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import TitledSection from "@components/display/TitledSection.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import { translate } from "@shared/translate";
import type { IntegrationShowPage } from "@generated/types/integrations";
import AccountChats from "./AccountChats.vue";
import CallLine from "./CallLine.vue";
import IntegrationFacts from "./IntegrationFacts.vue";
import OverviewLine from "./OverviewLine.vue";
import VersionLine from "./VersionLine.vue";

/**
 * A described integration beside the integrations: its facts, its actions, its history with Undo and its last calls, all
 * in one column.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<IntegrationShowPage, "reader" | "overview" | "chats">>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const titled = computed(() => ({ ...props.reader, fields: [], sections: [] }));
</script>

<template>
    <RecordReader :reader="titled">
        <template #main>
            <template v-if="overview">
                <div class="flex flex-col gap-7 pt-5 pb-7">
                    <IntegrationFacts :overview="overview" :chats="chats" />
                    <template v-if="chats">
                        <AccountChats :chats="chats" />
                    </template>
                    <TitledSection
                        :title="translate('integrations.frontend.overview.actions')"
                        :count="overview.actions.length"
                        is-inset
                        data-integration-actions
                    >
                        <ul class="m-0 list-none p-0">
                            <template v-for="action in overview.actions" :key="action.key">
                                <OverviewLine :name="action.label">
                                    <p class="m-0 truncate font-mono text-small text-text-3">{{ action.request }}</p>
                                    <template #end>
                                        <span class="flex-none text-small text-text-3">{{ action.permission }}</span>
                                    </template>
                                </OverviewLine>
                            </template>
                        </ul>
                    </TitledSection>
                    <TitledSection
                        :title="translate('integrations.frontend.overview.history')"
                        :count="overview.versionCount"
                        is-inset
                    >
                        <ul class="m-0 list-none p-0">
                            <template v-for="version in overview.versions" :key="version.number">
                                <VersionLine :version="version" />
                            </template>
                        </ul>
                    </TitledSection>
                    <template v-if="overview.callCount > 0">
                        <TitledSection
                            :title="translate('integrations.frontend.overview.calls')"
                            :count="overview.callCount"
                            is-inset
                        >
                            <template #aside>
                                <GhostButton size="small" :href="overview.callsHref" class="-mr-2.5" data-all-calls>
                                    {{ translate("integrations.frontend.overview.all_calls") }}
                                </GhostButton>
                            </template>
                            <ul class="m-0 list-none p-0">
                                <template v-for="call in overview.calls" :key="call.id">
                                    <CallLine :call="call" />
                                </template>
                            </ul>
                        </TitledSection>
                    </template>
                </div>
            </template>
        </template>
    </RecordReader>
</template>
