import { inject, provide, ref, type InjectionKey, type Ref } from "vue";

/** The shape the reader chose for each field of a tool that has more than one, by the path of the field. */
export type ToolShapes = Ref<Record<string, string>>;

const TOOL_SHAPES: InjectionKey<ToolShapes> = Symbol("tool shapes");

/** Keeps the chosen shapes for the fields of a tool and its example call. */
export function provideToolShapes(): ToolShapes {
    const shapes: ToolShapes = ref({});

    provide(TOOL_SHAPES, shapes);

    return shapes;
}

/** The chosen shapes of the tool around the component. */
export function useToolShapes(): ToolShapes {
    return inject(TOOL_SHAPES, () => ref({}), true);
}
