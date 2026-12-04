// A form's own editable copy of server data: the same shape with every field and list writable, all the way down.
export type EditableCopy<T> = T extends readonly (infer Item)[]
    ? EditableCopy<Item>[]
    : T extends object
      ? { -readonly [Key in keyof T]: EditableCopy<T[Key]> }
      : T;
