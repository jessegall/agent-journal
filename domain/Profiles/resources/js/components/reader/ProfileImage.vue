<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import TitledSection from "@components/display/TitledSection.vue";
import SaveMark from "@components/feedback/SaveMark.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Icon from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import { translate } from "@shared/translate";
import type { ProfileImageData } from "@generated/types/profiles";
import { useProfileSave } from "../../composables/profileSaves";
import ProfileError from "./ProfileError.vue";
import ProfileImageOption from "./ProfileImageOption.vue";

/**
 * The image a profile's agents start on, as a card that opens a menu of the named images, each with where its build
 * stands. Images are made and built on the Toolkits page.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    image: ProfileImageData;
}>();

const FIELD = "toolkitImageId";

const TRIGGER =
    "min-h-14 w-full gap-3 rounded-card border border-border-2 px-2.5 py-2 text-left hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus aria-expanded:border-border-3 aria-expanded:bg-bg-2";

// ----------[ Composables ]----------

const { status, error, save } = useProfileSave(FIELD);

// ----------[ Computed ]----------

const picked = computed(() => props.image.options.find((option) => option.value === props.image.value));

// ----------[ Methods ]----------

function pick(value: string): void {
    if (value !== props.image.value) save({ [FIELD]: value });
}
</script>

<template>
    <div class="px-6 py-4" data-profile-image>
        <TitledSection :title="translate('profiles.frontend.profile_image.title')" :level="3" compact>
            <template #aside><SaveMark :status="status" /></template>
            <Menu
                :label="translate('profiles.frontend.profile_image.pick')"
                align="left"
                :width="300"
                :trigger-class="image.value === '' ? `${TRIGGER} border-dashed` : TRIGGER"
                data-profile-image-pick
            >
                <template #trigger>
                    <IconTile icon="layers" />
                    <span class="flex min-w-0 flex-1 flex-col">
                        <span class="truncate text-field font-medium text-text">{{ picked?.label }}</span>
                        <template v-if="picked?.line">
                            <span class="truncate text-small text-text-3">{{ picked.line }}</span>
                        </template>
                    </span>
                    <template v-if="picked?.state">
                        <StateBadge :label="picked.state.label" :tone="picked.state.tone" is-still />
                    </template>
                    <template v-else>
                        <span class="text-small text-text-3">
                            {{ translate("profiles.frontend.profile_image.pick_image") }}
                        </span>
                    </template>
                    <Icon name="caret" :size="12" class="text-text-3" />
                </template>
                <template v-for="option in image.options" :key="option.value">
                    <ProfileImageOption
                        :option="option"
                        :is-picked="option.value === image.value"
                        @click="pick(option.value)"
                    />
                </template>
                <MenuSeparator />
                <MenuItem :href="image.imagesHref">
                    {{ translate("profiles.frontend.profile_image.images") }}
                </MenuItem>
            </Menu>
            <ProfileError :text="error" />
            <p class="mt-1 text-small text-text-3">{{ translate("profiles.frontend.profile_image.next_start") }}</p>
            <Link
                :href="image.imagesHref"
                class="mt-1 inline-flex items-center gap-1 self-start text-small text-text-2 hover:text-text hover:underline"
                data-profile-images
            >
                {{ translate("profiles.frontend.profile_image.images") }}
                <Icon name="arrow" :size="12" />
            </Link>
        </TitledSection>
    </div>
</template>
