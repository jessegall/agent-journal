<script setup lang="ts">
import { computed } from "vue";
import TitledSection from "@components/display/TitledSection.vue";
import SaveMark from "@components/feedback/SaveMark.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuNotice from "@components/menu/MenuNotice.vue";
import MenuSearch from "@components/menu/MenuSearch.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import type { ProfileImageData } from "@generated/types/profiles";
import { useChoiceSearch } from "../../composables/choiceSearch";
import { useProfileSave } from "../../composables/profileSaves";
import ProfileError from "./ProfileError.vue";
import ProfileImageOption from "./ProfileImageOption.vue";
import { useProfileWords } from "../../composables/profileWords";

/**
 * The image a profile's agents start on, as a quiet menu of the named images, each with where its build stands. Images
 * are made and built on the Toolkits page.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    image: ProfileImageData;
}>();

const FIELD = "toolkitImageId";

// ----------[ Composables ]----------

const word = useProfileWords();
const { status, error, save } = useProfileSave(FIELD);
const find = useChoiceSearch("profileImage", "imageSearch", () => props.image.search);

// ----------[ Computed ]----------

const picked = computed(() => props.image.options.find((option) => option.value === props.image.value));

const found = computed(() => {
    const words = find.value.trim().toLowerCase();

    return props.image.options.filter((option) => option.label.toLowerCase().includes(words));
});

// ----------[ Methods ]----------

function pick(value: string): void {
    if (value !== props.image.value) save({ [FIELD]: value });
}
</script>

<template>
    <div class="py-3.5" data-profile-image>
        <TitledSection :title="word('profile_image.title')" :level="3" compact>
            <template #aside>
                <SaveMark :status="status" />
                <Menu
                    :label="word('profile_image.pick')"
                    :width="300"
                    class="-mr-2"
                    look="select"
                    keeps-open-without-items
                    data-profile-image-pick
                >
                    <template #trigger>
                        <span class="truncate">{{ picked?.label }}</span>
                        <Icon name="caret" :size="12" class="text-text-3" />
                    </template>
                    <template #header>
                        <MenuSearch v-model="find" :label="word('profile_names.search')" />
                    </template>
                    <template v-for="option in found" :key="option.value">
                        <ProfileImageOption
                            :option="option"
                            :is-picked="option.value === image.value"
                            @click="pick(option.value)"
                        />
                    </template>
                    <template v-if="found.length === 0">
                        <MenuNotice :text="word('profile_image.none_found')" />
                    </template>
                    <MenuSeparator />
                    <MenuItem :href="image.imagesHref">
                        {{ word("profile_image.images") }}
                    </MenuItem>
                </Menu>
            </template>
            <ProfileError :text="error" />
        </TitledSection>
    </div>
</template>
