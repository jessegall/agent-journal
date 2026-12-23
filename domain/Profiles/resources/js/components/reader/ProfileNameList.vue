<script setup lang="ts">
import { computed, ref } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Toggle from "@components/form/Toggle.vue";
import type { RequestPayload } from "@inertiajs/core";
import { translate } from "@shared/translate";
import type { ProfileChoiceData } from "@generated/types/profiles";
import { useProfileSave } from "../../composables/profileSaves";
import ProfileError from "./ProfileError.vue";
import ProfileSaveMark from "./ProfileSaveMark.vue";

/**
 * One list of what a profile allows, such as its journal tools, each with its remove, and the Add of its slot below;
 * every change saves at once. A list with an All switch allows everything while it is empty, so its last item stays
 * and turning All off opens an empty list to add to; the note of its slot shows while not everything is allowed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    field: string;
    title: string;
    chosen: readonly string[];
    options: readonly ProfileChoiceData[];
    allLabel?: string;
    changeOf: (values: string[]) => RequestPayload;
}>();

// ----------[ State ]----------

const isPicking = ref(false);

// ----------[ Composables ]----------

const { status, error, save } = useProfileSave(props.field);

// ----------[ Computed ]----------

const hasAll = computed(() => props.allLabel !== undefined);
const isAll = computed(() => hasAll.value && props.chosen.length === 0 && !isPicking.value);
const isLastKept = computed(() => hasAll.value && props.chosen.length === 1);

const items = computed(() =>
    props.chosen.map((value) => ({
        value,
        label: props.options.find((option) => option.value === value)?.label ?? value,
    })),
);

const count = computed(() => (isAll.value ? translate("profiles.frontend.profile_names.all") : items.value.length));

// ----------[ Methods ]----------

function change(values: string[], done?: () => void): void {
    save(props.changeOf(values), done);
}

function add(value: string, done: () => void = () => undefined): void {
    if (props.chosen.includes(value)) done();
    else change([...props.chosen, value], done);
}

function remove(value: string): void {
    change(props.chosen.filter((other) => other !== value));
}

function flipAll(isOn: boolean): void {
    isPicking.value = !isOn;

    if (isOn && props.chosen.length > 0) change([]);
}
</script>

<template>
    <div class="flex flex-col gap-1" :data-profile-names="title">
        <div class="flex min-h-8 items-center gap-2">
            <span class="text-field text-text">{{ title }}</span>
            <span class="text-small text-text-3 tabular-nums" data-profile-count>{{ count }}</span>
            <span class="flex-1" />
            <ProfileSaveMark :status="status" />
            <template v-if="!isAll"><slot name="note" /></template>
            <template v-if="allLabel">
                <span class="flex items-center gap-2 text-small text-text-2">
                    <span aria-hidden="true">{{ translate("profiles.frontend.profile_names.all") }}</span>
                    <Toggle :label="allLabel" :model-value="isAll" data-profile-all @update:model-value="flipAll" />
                </span>
            </template>
        </div>
        <template v-if="isAll">
            <p class="text-small text-text-3" data-profile-all-line>{{ allLabel }}</p>
        </template>
        <template v-else>
            <ul class="flex flex-col">
                <template v-for="item in items" :key="item.value">
                    <li class="flex min-h-8 items-center gap-2 rounded-control px-1 hover:bg-hover" data-profile-item>
                        <code class="min-w-0 flex-1 truncate text-small text-text">{{ item.label }}</code>
                        <template v-if="!isLastKept">
                            <IconButton
                                icon="close"
                                size="sm"
                                :label="translate('profiles.frontend.profile_names.remove', { name: item.label })"
                                @click="remove(item.value)"
                            />
                        </template>
                    </li>
                </template>
            </ul>
            <template v-if="items.length === 0">
                <p class="text-small text-text-3">{{ translate("profiles.frontend.profile_names.none") }}</p>
            </template>
            <slot name="add" :add="add" />
        </template>
        <ProfileError :text="error" />
    </div>
</template>
