<script setup lang="ts">
import Field from "@components/form/Field.vue";
import type { ReplacedTextData } from "@generated/types/integrations";

/**
 * A text of an integration that cannot be typed in: on its own, or struck through above the one a change gives in its
 * place.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    replaced: ReplacedTextData;
}>();
</script>

<template>
    <template v-if="replaced.previous">
        <Field v-slot="{ id }" :label="label">
            <div
                :id="id"
                class="input flex h-17 shrink-0 flex-col justify-center gap-1.5 leading-[1.4]"
                data-replaced-text
            >
                <span class="truncate">
                    <del class="removed-words px-1">{{ replaced.previous }}</del>
                </span>
                <span class="truncate">
                    <ins class="added-words px-1 no-underline">{{ replaced.text }}</ins>
                </span>
            </div>
        </Field>
    </template>
    <template v-else>
        <Field :model-value="replaced.text" :label="label" readonly />
    </template>
</template>
