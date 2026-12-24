<script setup lang="ts">
import { computed } from "vue";
import { useForm } from "@inertiajs/vue3";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { PluginReviewPage } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginBar from "../../components/PluginBar.vue";
import PluginChecks from "../../components/PluginChecks.vue";
import PluginColumns from "../../components/PluginColumns.vue";
import PluginDetails from "../../components/PluginDetails.vue";
import PluginFacts from "../../components/PluginFacts.vue";
import PluginPage from "../../components/PluginPage.vue";
import PluginRefusal from "../../components/PluginRefusal.vue";
import PluginRights from "../../components/PluginRights.vue";
import PluginSection from "../../components/PluginSection.vue";
import PluginSkills from "../../components/PluginSkills.vue";
import PluginTools from "../../components/PluginTools.vue";
import PluginTop from "../../components/PluginTop.vue";
import { usePluginRefusal } from "../../composables/pluginRefusal";

/**
 * The review of one release: what it may do and what it brings, before the owner approves exactly this copy.
 */

// ----------[ Setup ]----------

const props = defineProps<PluginReviewPage>();

// ----------[ State ]----------

const form = useForm({});

// ----------[ Composables ]----------

const refusal = usePluginRefusal();

// ----------[ Computed ]----------

const meta = computed(() => [props.review.version, props.review.source, props.review.place]);

// ----------[ Methods ]----------

function approve(): void {
    const approval = props.review.approval;

    if (approval) form.transform(() => ({ digest: approval.digest })).post(approval.href);
}
</script>

<template>
    <PluginPage>
        <template #bar>
            <PluginBar :steps="breadcrumbs" :title="title" at="review">
                <GhostButton :href="breadcrumbs[0]?.href">
                    {{ translate("core.frontend.words.cancel") }}
                </GhostButton>
                <template v-if="review.approval">
                    <PrimaryButton :pending="form.processing" data-plugin-approve @click="approve">
                        {{ translate("plugins.frontend.review.approve") }}
                    </PrimaryButton>
                </template>
            </PluginBar>
        </template>
        <PluginTop :title="review.name" :meta="meta"><StateBadge v-bind="review.state" /></PluginTop>
        <PluginRefusal :refusal="refusal" />
        <PluginColumns has-line>
            <template #main>
                <PluginRights :rights="review.contents.rights" />
                <PluginChecks :checks="review.contents.checks" />
            </template>
            <template #side>
                <PluginSection :title="translate('plugins.frontend.review.origin')">
                    <PluginFacts :facts="review.origin" code class="mt-1" />
                </PluginSection>
                <PluginSkills :skills="review.contents.skills" />
                <PluginTools :tools="review.contents.tools" />
                <template v-if="review.settings.length > 0">
                    <PluginSection
                        :title="translate('plugins.frontend.review.settings')"
                        :count="review.settings.length"
                    >
                        <PluginFacts :facts="review.settings" class="mt-1" />
                    </PluginSection>
                </template>
                <PluginDetails :details="review.contents.details" />
            </template>
        </PluginColumns>
    </PluginPage>
</template>
