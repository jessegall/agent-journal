<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import IconButton from "@components/button/IconButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import TitledSection from "@components/display/TitledSection.vue";
import SaveMark from "@components/feedback/SaveMark.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuNotice from "@components/menu/MenuNotice.vue";
import MenuSearch from "@components/menu/MenuSearch.vue";
import type { PageActionData } from "@generated/types/core";
import type { ProfileSkillsData } from "@generated/types/profiles";
import { useChoiceSearch } from "../../composables/choiceSearch";
import { useProfileSave } from "../../composables/profileSaves";
import ProfileError from "./ProfileError.vue";
import { useProfileWords } from "../../composables/profileWords";

/**
 * The skills a profile's agents read first: those chosen for it, which can be removed, and folded below them those every
 * agent reads.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    skills: ProfileSkillsData;
    reset?: PageActionData | null;
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Composables ]----------

const find = useChoiceSearch("profile", "skillSearch", () => props.skills.search);
const word = useProfileWords();
const { status, error, save } = useProfileSave("skillIds");

// ----------[ Computed ]----------

const found = computed(() => {
    const words = find.value.trim().toLowerCase();

    return props.skills.available.filter((skill) => skill.label.toLowerCase().includes(words));
});

// ----------[ Methods ]----------

function add(id: string): void {
    save({ addSkill: id });
}

function remove(id: string): void {
    save({ removeSkill: id });
}
</script>

<template>
    <div class="py-3.5" data-profile-skills>
        <TitledSection :title="word('profile_skills.title')" :level="3" compact>
            <template #beside>
                <span class="text-small text-text-3">{{ word("profile_skills.read_first") }}</span>
            </template>
            <template #aside>
                <SaveMark :status="status" />
                <template v-if="reset">
                    <PageActionButton :action="reset" is-quiet data-reset-skills />
                </template>
                <Menu :label="word('profile_skills.add')" :width="300" class="-mr-2.5" look="small" data-add-skill>
                    <template #trigger>
                        <Icon name="plus" :size="13" />
                        {{ word("profile_skills.add") }}
                    </template>
                    <MenuSearch v-model="find" :label="word('profile_skills.find')" />
                    <template v-for="skill in found" :key="skill.value">
                        <MenuItem :data-skill-option="skill.value" @click="add(skill.value)">
                            <span class="flex min-w-0 flex-col">
                                <span class="truncate">{{ skill.label }}</span>
                                <span class="truncate text-small text-text-3">{{ skill.line }}</span>
                            </span>
                        </MenuItem>
                    </template>
                    <template v-if="found.length === 0">
                        <MenuNotice :text="word('profile_skills.none_found')" />
                    </template>
                </Menu>
            </template>
            <ul class="flex flex-col">
                <template v-for="skill in skills.chosen" :key="skill.value">
                    <li class="flex min-h-9 items-center gap-2" data-profile-skill>
                        <span
                            class="flex min-w-0 flex-1 items-baseline gap-2.5 @max-xl/page:flex-col @max-xl/page:gap-0"
                        >
                            <span class="flex-none text-body">{{ skill.label }}</span>
                            <span class="truncate text-small text-text-3">{{ skill.line }}</span>
                        </span>
                        <IconButton
                            icon="close"
                            size="sm"
                            :label="word('profile_skills.remove', { name: skill.label })"
                            @click="remove(skill.value)"
                        />
                    </li>
                </template>
            </ul>
            <BaseButton
                class="flex h-7.5 items-center gap-2 self-start text-small text-text-3 hover:text-text"
                :aria-expanded="isOpen"
                data-every-agent-skills
                @click="isOpen = !isOpen"
            >
                <Icon name="chevron" :size="12" :class="{ 'rotate-90': isOpen }" />
                {{ word("profile_skills.every_agent", { count: skills.everyAgent.length }) }}
            </BaseButton>
            <template v-if="isOpen">
                <ul class="pl-5 text-body text-text-2">
                    <template v-for="skill in skills.everyAgent" :key="skill.value">
                        <li class="flex min-h-7.5 items-center">
                            {{ skill.label }}
                        </li>
                    </template>
                </ul>
            </template>
            <ProfileError :text="error" />
        </TitledSection>
    </div>
</template>
