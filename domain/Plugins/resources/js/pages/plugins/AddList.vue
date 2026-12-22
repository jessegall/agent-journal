<script setup lang="ts">
import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Input from "@components/form/Input.vue";
import type { PluginAddListPage } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginAddFrame from "../../components/PluginAddFrame.vue";
import PluginOffers from "../../components/PluginOffers.vue";
import PluginSection from "../../components/PluginSection.vue";
import { usePluginRefusal } from "../../composables/pluginRefusal";

/**
 * Adds a plugin from a list at an address, which only says where its releases are.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<PluginAddListPage>>();

const SCHEME = "https://";

// ----------[ State ]----------

const typed = ref(props.address ?? "");
const isReading = ref(false);

// ----------[ Composables ]----------

const flashed = usePluginRefusal();

// ----------[ Computed ]----------

const refusal = computed(() => flashed.value ?? props.listing.refusal);
const count = computed(() => (props.address === null ? undefined : props.listing.offers.length));

// ----------[ Methods ]----------

function read(): void {
    router.get(
        props.ways.find((way) => way.isChosen)?.href ?? "",
        { address: typed.value.trim() },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => (isReading.value = true),
            onFinish: () => (isReading.value = false),
        },
    );
}
</script>

<template>
    <PluginAddFrame v-bind="{ title, breadcrumbs, ways, toReview, refusal }">
        <template #refused>
            <SecondaryButton size="small" :pending="isReading" @click="read">
                {{ translate("plugins.frontend.add_list.retry") }}
            </SecondaryButton>
        </template>
        <PluginSection :title="translate('plugins.frontend.add_list.title')" :count="count">
            <form class="mt-1 mb-2 flex items-center gap-2" @submit.prevent="read">
                <Input
                    v-model="typed"
                    size="lg"
                    class="flex-1"
                    :placeholder="SCHEME"
                    :aria-label="translate('plugins.frontend.add_list.address')"
                />
                <SecondaryButton type="submit" size="large" :pending="isReading">
                    {{ translate("plugins.frontend.add_list.read") }}
                </SecondaryButton>
            </form>
            <PluginOffers :offers="listing.offers" :stage-href="stageHref" />
        </PluginSection>
    </PluginAddFrame>
</template>
