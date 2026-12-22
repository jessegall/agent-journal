<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import TitledSection from "@components/display/TitledSection.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ProfileImageData } from "@generated/types/profiles";
import ProfilePick from "./ProfilePick.vue";

/**
 * The image a profile's agents start on, picked from the named images; choosing another saves it at once. Images are
 * made and built on the Toolkits page.
 */

// ----------[ Setup ]----------

defineProps<{
    image: ProfileImageData;
}>();
</script>

<template>
    <div class="px-6 py-4" data-profile-image>
        <TitledSection :title="translate('profiles.frontend.profile_image.title')" :level="3" compact>
            <div class="-mx-2 flex flex-col">
                <ProfilePick
                    name="toolkitImageId"
                    :label="translate('profiles.frontend.profile_image.pick')"
                    :value="image.value"
                    :options="image.options"
                />
            </div>
            <div class="flex items-center gap-3">
                <StateBadge v-if="image.state" :label="image.state.label" :tone="image.state.tone" is-still />
                <Link
                    :href="image.imagesHref"
                    class="inline-flex items-center gap-1 text-small text-text-2 hover:text-text hover:underline"
                    data-profile-images
                >
                    {{ translate("profiles.frontend.profile_image.images") }}
                    <Icon name="arrow" :size="12" />
                </Link>
            </div>
        </TitledSection>
    </div>
</template>
