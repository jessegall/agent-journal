<script setup lang="ts">
const readFirst = () => {
    const first = findFirst();
    if (first === undefined) {
        clearFirst();
        return;
    }
    const prepared = prepareFirst(first, selectedFirst.value);
    storeFirst(prepared);
};
</script>
