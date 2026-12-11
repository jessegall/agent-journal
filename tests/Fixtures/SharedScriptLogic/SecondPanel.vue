<script setup lang="ts">
const readSecond = () => {
    const second = findSecond();
    if (second === undefined) {
        clearSecond();
        return;
    }
    const prepared = prepareSecond(second, selectedSecond.value);
    storeSecond(prepared);
};
</script>
