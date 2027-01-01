<script setup lang="ts">
import { computed, ref } from "vue";
import { Link, router } from "@inertiajs/vue3";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import Input from "@components/form/Input.vue";
import Select from "@components/form/Select.vue";
import { showToast } from "@shared/toasts";
import { translate } from "@shared/translate";
import type { AccountSkillData, AccountSkillsData } from "@generated/types/integrations";

/**
 * The skills that are read before this account is used: each once for each of its rows, and the way to add one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    skills: AccountSkillsData;
}>();

const ANY = "any";

// ----------[ State ]----------

const isAdding = ref(false);
const search = ref("");
const chosenSkill = ref<AccountSkillData | null>(null);
const chosenAction = ref(ANY);
const openAt = ref<string | null>(null);

// ----------[ Computed ]----------

const paired = computed(() =>
    props.skills.skills.flatMap((skill) =>
        skill.pairings.map((pairing) => ({ skill, pairing, id: `${skill.id}-${pairing.position}` })),
    ),
);

const found = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.skills.skills.filter((skill) => skill.name.toLowerCase().includes(query));
});

const actionOptions = computed(() =>
    props.skills.actions.map((choice) => ({ value: choice.action ?? ANY, label: choice.label })),
);

// ----------[ Methods ]----------

function rowOf(): Record<string, unknown> {
    const action = chosenAction.value === ANY ? {} : { action: chosenAction.value };

    return { key: "integration.before", account: props.skills.account, ...action };
}

function post(skill: AccountSkillData, triggers: Record<string, unknown>[], done: () => void = () => {}): void {
    router.post(skill.saveHref, { triggers, triggerVersion: skill.triggerVersion } as never, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: done,
    });
}

function close(): void {
    isAdding.value = false;
    openAt.value = null;
    search.value = "";
    chosenSkill.value = null;
    chosenAction.value = ANY;
}

function open(id: string, action: string | null): void {
    close();
    openAt.value = id;
    chosenAction.value = action ?? ANY;
}

function add(): void {
    const skill = chosenSkill.value;

    if (skill) post(skill, [...skill.triggers, rowOf()], close);
}

function save(skill: AccountSkillData, position: number): void {
    post(
        skill,
        skill.triggers.map((row, at) => (at === position ? { ...rowOf(), onlyFor: row.onlyFor } : row)),
        close,
    );
}

function remove(skill: AccountSkillData, position: number): void {
    const before = skill.triggers;

    post(
        skill,
        before.filter((_, at) => at !== position),
        () => {
            close();
            offerUndo(skill.id, before);
        },
    );
}

function offerUndo(skillId: string, rows: Record<string, unknown>[]): void {
    showToast(translate("integrations.frontend.skills.removed"), "info", {
        label: translate("integrations.frontend.skills.undo"),
        run: () => {
            const skill = props.skills.skills.find((offered) => offered.id === skillId);

            if (skill) post(skill, rows);
        },
    });
}
</script>

<template>
    <section class="flex flex-col gap-1" data-account-skills @keydown.esc="close">
        <h3 class="m-0 text-small font-normal text-text-3">{{ translate("integrations.frontend.skills.heading") }}</h3>
        <ul class="m-0 flex list-none flex-col p-0">
            <li v-for="entry in paired" :key="entry.id">
                <button
                    v-if="openAt !== entry.id"
                    type="button"
                    class="flex w-full items-center gap-2.25 rounded-lg px-2.75 py-1 text-left hover:bg-hover max-sm:py-2.25"
                    data-account-skill-row
                    @click="open(entry.id, entry.skill.triggers[entry.pairing.position].action as string | null)"
                >
                    <Icon name="book" class="flex-none text-text-3" />
                    <span class="min-w-0 truncate text-small">{{ entry.skill.name }}</span>
                    <span class="rounded-[5px] bg-chip px-1.75 text-small">{{ entry.pairing.action }}</span>
                </button>
                <div v-else class="flex flex-col gap-3 rounded-xl border border-border-2 bg-raised p-2.75">
                    <div class="flex items-center gap-2.25">
                        <Icon name="book" class="flex-none text-text-3" />
                        <span class="min-w-0 flex-1 truncate text-small">{{ entry.skill.name }}</span>
                        <Link :href="entry.skill.href" class="text-small text-text-2">
                            {{ translate("integrations.frontend.skills.open") }}
                        </Link>
                    </div>
                    <Select v-model="chosenAction" :options="actionOptions" />
                    <div class="flex items-center gap-1">
                        <GhostButton
                            size="small"
                            data-account-skill-remove
                            @click="remove(entry.skill, entry.pairing.position)"
                        >
                            {{ translate("core.frontend.words.remove") }}
                        </GhostButton>
                        <span class="flex-1" />
                        <GhostButton size="small" @click="close">
                            {{ translate("core.frontend.words.cancel") }}
                        </GhostButton>
                        <PrimaryButton
                            size="small"
                            data-account-skill-save
                            @click="save(entry.skill, entry.pairing.position)"
                        >
                            {{ translate("core.frontend.words.save") }}
                        </PrimaryButton>
                    </div>
                </div>
            </li>
            <li
                v-if="isAdding"
                class="flex flex-col gap-2 rounded-xl border border-border-2 bg-raised p-2.75"
                data-account-skill-form
            >
                <template v-if="chosenSkill">
                    <div class="flex items-center gap-2.25">
                        <Icon name="book" class="flex-none text-text-3" />
                        <span class="min-w-0 flex-1 truncate text-small">{{ chosenSkill.name }}</span>
                    </div>
                    <Select v-model="chosenAction" :options="actionOptions" />
                    <div class="flex justify-end gap-1">
                        <GhostButton size="small" @click="close">
                            {{ translate("core.frontend.words.cancel") }}
                        </GhostButton>
                        <PrimaryButton size="small" data-account-skill-save @click="add">
                            {{ translate("core.frontend.words.save") }}
                        </PrimaryButton>
                    </div>
                </template>
                <template v-else>
                    <Input
                        v-model="search"
                        :placeholder="translate('integrations.frontend.skills.skill')"
                        :aria-label="translate('integrations.frontend.skills.skill')"
                        data-account-skill-search
                    />
                    <button
                        v-for="skill in found"
                        :key="skill.id"
                        type="button"
                        class="flex items-center gap-2.25 rounded-control px-1.75 py-1.5 text-left text-field hover:bg-hover"
                        data-account-skill-offer
                        @click="chosenSkill = skill"
                    >
                        <Icon name="book" class="flex-none text-text-3" />
                        <span class="min-w-0 flex-1 truncate">{{ skill.name }}</span>
                    </button>
                </template>
            </li>
            <li v-else>
                <button
                    type="button"
                    class="flex w-full items-center gap-2.25 px-2.75 py-1 max-sm:py-2.25"
                    data-account-skill-add
                    @click="(close(), (isAdding = true))"
                >
                    <Icon name="plus" class="text-text-3" />
                    <span class="text-small text-text-2">{{ translate("integrations.frontend.skills.add") }}</span>
                </button>
            </li>
        </ul>
    </section>
</template>
