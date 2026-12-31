<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import type { WrittenPlaceData } from "@generated/types/chat";
import type { TextBlockData } from "@generated/types/core";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import WrittenCodeBlock from "./WrittenCodeBlock.vue";
import WrittenText from "./WrittenText.vue";
import { writtenBlocksOf, type WrittenBlock } from "../../writtenBlocks";

/**
 * The words of a message as its writer typed them, with the lines they quote as a quote, their code blocks as code and
 * a line that names a place as a link to it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    text: string;
    places?: WrittenPlaceData[];
    blocks?: TextBlockData[];
}>();

// ----------[ Computed ]----------

const written = computed(() =>
    writtenBlocksOf(props.text, props.places).map((block) => ({ ...block, type: typeOf(block) })),
);

// ----------[ Methods ]----------

function typeOf({ code, place, isQuote }: WrittenBlock): "code" | "place" | "quote" | "words" {
    if (code) return "code";
    if (place) return "place";

    return isQuote ? "quote" : "words";
}
</script>

<template>
    <div class="flex min-w-0 flex-col gap-2 text-body whitespace-pre-wrap text-text [overflow-wrap:anywhere]">
        <template v-for="(block, index) in written" :key="index">
            <SwitchCase :value="block.type">
                <template #code>
                    <div class="min-w-0 whitespace-normal">
                        <WrittenCodeBlock :written="block.code!" :blocks="blocks" />
                    </div>
                </template>
                <template #place>
                    <p>
                        <Link :href="block.place!.href" class="underline" data-written-place>
                            {{ block.place!.label }}
                        </Link>
                    </p>
                </template>
                <template #quote>
                    <blockquote class="border-l-2 border-border-3 pl-3 text-text-2" data-written-quote>
                        <WrittenText :text="block.text" />
                    </blockquote>
                </template>
                <template #words>
                    <p><WrittenText :text="block.text" /></p>
                </template>
            </SwitchCase>
        </template>
    </div>
</template>
