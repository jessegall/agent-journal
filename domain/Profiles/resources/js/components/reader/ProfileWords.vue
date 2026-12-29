<script setup lang="ts">
import { computed, ref, useTemplateRef } from "vue";
import Field from "@components/form/Field.vue";
import RichText from "@components/text/RichText.vue";
import { useTypedText } from "@shared/useTypedText";
import { updateProfileLimits, type ProfileChoiceData } from "@generated/types/profiles";
import { useProfileSave } from "../../composables/profileSaves";
import PlaceholderMenu from "./PlaceholderMenu.vue";
import ProfileError from "./ProfileError.vue";
import ProfileQuietText from "./ProfileQuietText.vue";
import ProfileTextField from "./ProfileTextField.vue";
import { useProfileWords } from "../../composables/profileWords";

/**
 * The words of a profile: its name, the line that says what it is for and the brief its agents read. A new profile shows
 * them as boxed fields; an existing one reads them as words that are changed in place, its brief as written text until
 * it is clicked.
 */

// ----------[ Types ]----------

export type ProfileWordsPart = "name" | "description" | "brief";

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        parts: readonly ProfileWordsPart[];
        name?: string;
        description?: string;
        brief?: string;
        briefHtml?: string;
        placeholders?: readonly ProfileChoiceData[];
        isBoxed?: boolean;
    }>(),
    {
        name: "",
        description: "",
        brief: "",
        briefHtml: "",
        placeholders: () => [],
        isBoxed: false,
    },
);

// ----------[ State ]----------

const nameField = useTemplateRef<InstanceType<typeof Field>>("nameField");
const isWriting = ref(false);

// ----------[ Composables ]----------

const word = useProfileWords();
const nameSave = useProfileSave("name");
const lineSave = useProfileSave("description");
const briefSave = useProfileSave("brief");
const { typed, give, giveSoon } = useTypedText(() => props.brief, saveBrief);

// ----------[ Computed ]----------

const count = computed(() =>
    word("profile_words.count", {
        count: String(props.description.length),
        limit: String(updateProfileLimits.description),
    }),
);

const isRead = computed(() => !isWriting.value && props.brief !== "");

// ----------[ Methods ]----------

function saveBrief(brief: string): void {
    if (brief !== "") briefSave.save({ brief });
}

function insert(words: string): void {
    const brief = typed.value === "" ? words : `${typed.value} ${words}`;

    if (props.isBoxed) {
        briefSave.save({ brief });

        return;
    }

    typed.value = brief;
    give();
}

function leave(): void {
    give();
    isWriting.value = false;
}

// ----------[ Exports ]----------

defineExpose({
    focusName: (): void => nameField.value?.focus(),
});
</script>

<template>
    <template v-if="isBoxed">
        <div class="flex flex-col gap-4" data-profile-words>
            <template v-if="parts.includes('name')">
                <Field
                    ref="nameField"
                    :model-value="name"
                    :label="word('profile_top.name')"
                    :maxlength="updateProfileLimits.name"
                    :error="nameSave.error.value ?? undefined"
                    data-profile-text="name"
                    @update:model-value="(typedName: string) => nameSave.save({ name: typedName })"
                />
            </template>
            <template v-if="parts.includes('description')">
                <Field
                    :model-value="description"
                    :label="word('profile_top.description')"
                    :maxlength="updateProfileLimits.description"
                    :error="lineSave.error.value ?? undefined"
                    data-profile-text="description"
                    @update:model-value="(line: string) => lineSave.save({ description: line })"
                >
                    <template #aside>
                        <span class="text-small text-text-3 tabular-nums">{{ count }}</span>
                    </template>
                </Field>
            </template>
            <template v-if="parts.includes('brief')">
                <Field
                    :model-value="brief"
                    :label="word('profile_top.brief')"
                    :error="briefSave.error.value ?? undefined"
                    multiline
                    :rows="9"
                    data-profile-text="brief"
                    @update:model-value="(text: string) => briefSave.save({ brief: text })"
                >
                    <template #aside><PlaceholderMenu :placeholders="placeholders" @pick="insert" /></template>
                </Field>
            </template>
        </div>
    </template>
    <template v-else>
        <div class="flex flex-col gap-1" data-profile-words>
            <template v-if="parts.includes('name')">
                <ProfileQuietText
                    name="name"
                    :value="name"
                    :label="word('profile_top.name')"
                    is-title
                />
            </template>
            <template v-if="parts.includes('description')">
                <ProfileQuietText
                    name="description"
                    :value="description"
                    :label="word('profile_top.description')"
                    :placeholder="word('profile_top.description_offer')"
                    :maxlength="updateProfileLimits.description"
                    allows-blank
                />
            </template>
            <template v-if="parts.includes('brief')">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-body font-semibold">{{ word("profile_words.reads") }}</h3>
                    <PlaceholderMenu :placeholders="placeholders" @pick="insert" />
                </div>
                <template v-if="isRead">
                    <div
                        role="button"
                        tabindex="0"
                        :aria-label="word('profile_top.brief')"
                        class="-mx-2 cursor-text rounded-control px-2 py-1 hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus"
                        data-profile-brief-read
                        @click="isWriting = true"
                        @keydown.enter.prevent="isWriting = true"
                    >
                        <RichText class="text-card" :html="briefHtml" />
                    </div>
                </template>
                <template v-else>
                    <ProfileTextField
                        v-model="typed"
                        :label="word('profile_top.brief')"
                        :is-refused="briefSave.error.value !== null"
                        :autofocus="isWriting"
                        data-profile-text="brief"
                        @input="giveSoon"
                        @blur="leave"
                    />
                </template>
                <ProfileError :text="briefSave.error.value" />
            </template>
        </div>
    </template>
</template>
