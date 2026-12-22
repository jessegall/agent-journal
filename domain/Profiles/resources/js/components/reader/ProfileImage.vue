<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import TitledSection from "@components/display/TitledSection.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ProfileImageLineData } from "@generated/types/profiles";

/**
 * The image a profile's agents start in, read only: its toolkits and its build state, with the way to its Toolkits.
 */

// ----------[ Setup ]----------

defineProps<{
    image: ProfileImageLineData;
}>();
</script>

<template>
    <div class="px-6 py-4" data-profile-image>
        <TitledSection :title="translate('profiles.frontend.profile_image.title')" :level="3" compact>
            <div class="flex items-center gap-3 rounded-card border border-line px-3 py-2.5">
                <Icon name="toolbox" :size="16" class="flex-none text-text-3" />
                <span class="min-w-0 flex-1 truncate text-field text-text">{{ image.name }}</span>
                <StateBadge :label="image.state.label" :tone="image.state.tone" is-still />
            </div>
            <Link
                :href="image.toolkitsHref"
                class="inline-flex items-center gap-1 self-start text-small text-text-2 hover:text-text hover:underline"
                data-profile-toolkits
            >
                {{ translate("profiles.frontend.profile_image.toolkits") }}
                <Icon name="arrow" :size="12" />
            </Link>
        </TitledSection>
    </div>
</template>
