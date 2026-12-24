<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import { messageTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import ReachMenu from "./ReachMenu.vue";
import type { IntegrationOverviewData } from "@generated/types/integrations";

/**
 * Whether an integration works, where its requests go, what it signs in with and where it is used.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    overview: IntegrationOverviewData;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const refusal = computed(() => {
    const { refusal: refused, refusedAt } = props.overview;

    return refused && refusedAt ? `${refused} ${messageTime(refusedAt, now.value)}` : undefined;
});
</script>

<template>
    <FactList fixed-terms class="gap-y-2 px-6 [&_dd]:text-text" data-integration-facts>
        <FactItem :term="translate('integrations.frontend.overview.state')">
            <template v-if="refusal">
                <span class="text-tone-warn">{{ overview.state }} · {{ refusal }}</span>
            </template>
            <template v-else>{{ overview.state }}</template>
        </FactItem>
        <FactItem :term="translate('integrations.frontend.overview.address')">
            <span class="wrap-anywhere">{{ overview.address }}</span>
        </FactItem>
        <FactItem :term="translate('integrations.frontend.overview.sign_in')">
            {{ overview.signIn }}
            <template v-if="overview.signInKey">
                ·
                <Link
                    :href="overview.signInKey.href"
                    class="rounded-control underline decoration-border-3 underline-offset-3 hover:decoration-current focus-visible:outline-2 focus-visible:outline-focus"
                    data-sign-in-key
                >
                    {{ overview.signInKey.name }}
                </Link>
            </template>
        </FactItem>
        <FactItem :term="translate('integrations.frontend.overview.used_in')">
            <template v-if="overview.reaches.length > 0">
                <ReachMenu :used-in="overview.usedIn" :reaches="overview.reaches" />
            </template>
            <template v-else>{{ overview.usedIn }}</template>
        </FactItem>
    </FactList>
</template>
