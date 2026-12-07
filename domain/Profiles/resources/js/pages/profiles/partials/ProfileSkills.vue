<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import { computed, ref } from "vue";
import Icon from "@components/icon/Icon.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuTrigger from "@components/menu/MenuTrigger.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingItem from "@components/display/SettingItem.vue";
import TextLink from "@components/Text/TextLink.vue";
import Toast from "@components/feedback/Toast.vue";
import { sendPageAction } from "@shared/pageActions";
import { skillAccess, skill as skillRoute } from "@generated/routes/accounts";
import type { GivenSkill, ProfileSkillList } from "@generated/types/profiles";
import type { SkillAccess, SkillItem } from "@shared/CoreTypes";
import ProfileSkillItem from "./ProfileSkillItem.vue";
import { oneOf } from "@shared/skillWords";
import HintText from "@components/Text/HintText.vue";

/**
 * A profile's skills (Home v6 step 51): each skill its agents get, as Access or Mandatory, with a cross that takes it
 * away (with Undo), and Add a skill for those it cannot load yet. A mandatory skill that is off is named in a note.
 */
const props = defineProps<{ profileKey: string; profileLabel: string; skills: ProfileSkillList }>();


const takenAway = ref<GivenSkill | null>(null);

const mandatoryWhileOff = computed(() =>
    props.skills.given.filter((given) => given.access === "mandatory" && !given.skill.isOn),
);

const offNote = computed(() => {
    const keys = mandatoryWhileOff.value.map((given) => given.skill.key).join(", ");
    const isMany = mandatoryWhileOff.value.length > 1;

    return isMany
        ? `${keys} are mandatory here but turned off, so ${oneOf(props.profileLabel)} starts without them.`
        : `${keys} is mandatory here but turned off, so ${oneOf(props.profileLabel)} starts without it.`;
});

/**
 * A skill Add a skill offers, marked when it is turned off.
 */
function addLabelOf(item: SkillItem): string {
    return item.isOn ? item.key : `${item.key} (off)`;
}

const summary = computed(() => {
    const mandatory = props.skills.given.filter((given) => given.access === "mandatory").length;

    return `${mandatory} mandatory · ${props.skills.given.length - mandatory} with access`;
});

function choose(key: string, selected: SkillAccess): void {
    sendPageAction(skillAccess({ skill: key, profile: props.profileKey }), { access: selected }, { only: ["skills"] });
}

function takeAway(given: GivenSkill): void {
    sendPageAction(skillAccess({ skill: given.skill.key, profile: props.profileKey }), { access: "none" }, {
        only: ["skills"],
        onSuccess: () => (takenAway.value = given),
    });
}

function giveBack(given: GivenSkill): void {
    takenAway.value = null;
    choose(given.skill.key, given.access);
}
</script>

<template>
    <TitledSection title="Skills" :level="3" compact data-profile-skills>
        <template #summary><span class="text-small text-text-3">{{ summary }}</span></template>
        <template #actions>
            <MenuTrigger label="Add a skill">
                <template v-if="skills.addable.length === 0">
                    <MenuItem disabled>Every skill is added</MenuItem>
                </template>
                <template v-for="row in skills.addable" :key="row.key">
                    <MenuItem :data-add-skill="row.key" @click="choose(row.key, 'access')">{{ addLabelOf(row) }}</MenuItem>
                </template>
            </MenuTrigger>
        </template>

        <template v-if="mandatoryWhileOff.length > 0">
            <p class="flex items-start gap-2 rounded-lg border border-line p-3 text-text-2" role="note">
                <Icon name="alert" size="sm" />
                <span
                    >{{ offNote }}
                    <TextLink :href="skillRoute(mandatoryWhileOff[0]?.skill.key ?? '')">Open it on Skills</TextLink></span
                >
            </p>
        </template>

        <SettingGroup>
            <template v-if="skills.given.length === 0">
                <SettingItem title="No skills yet" :hint="`Add one so ${oneOf(profileLabel)} can load it.`" />
            </template>
            <template v-for="given in skills.given" :key="given.skill.key">
                <ProfileSkillItem
                    :skill="given.skill"
                    :access="given.access"
                    :profile-label="profileLabel"
                    @choose="(chosen: SkillAccess) => choose(given.skill.key, chosen)"
                    @take-away="takeAway(given)"
                />
            </template>
        </SettingGroup>
        <HintText>
            Agents read mandatory skills before starting and use skills they have access to as needed.
        </HintText>

        <Teleport to="body">
            <template v-if="takenAway">
                <Toast
                    :text="`Took ${takenAway.skill.key} away from ${profileLabel}`"
                    undo
                    @undo="giveBack(takenAway)"
                    @close="takenAway = null"
                />
            </template>
        </Teleport>
    </TitledSection>
</template>
