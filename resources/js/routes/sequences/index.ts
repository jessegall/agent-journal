import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/sequences',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/new'
*/
export const newMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newMethod.url(options),
    method: 'get',
})

newMethod.definition = {
    methods: ["get","head"],
    url: '/sequences/new',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/new'
*/
newMethod.url = (options?: RouteQueryOptions) => {
    return newMethod.definition.url + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/new'
*/
newMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newMethod.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/new'
*/
newMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: newMethod.url(options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/new'
*/
const newMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newMethod.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/new'
*/
newMethodForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newMethod.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/new'
*/
newMethodForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newMethod.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

newMethod.form = newMethodForm

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs'
*/
export const runs = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: runs.url(options),
    method: 'get',
})

runs.definition = {
    methods: ["get","head"],
    url: '/sequences/runs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs'
*/
runs.url = (options?: RouteQueryOptions) => {
    return runs.definition.url + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs'
*/
runs.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: runs.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs'
*/
runs.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: runs.url(options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs'
*/
const runsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: runs.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs'
*/
runsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: runs.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs'
*/
runsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: runs.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

runs.form = runsForm

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/{sequence}/edit'
*/
export const edit = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/sequences/{sequence}/edit',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/{sequence}/edit'
*/
edit.url = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { sequence: args }
    }

    if (Array.isArray(args)) {
        args = {
            sequence: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        sequence: args.sequence,
    }

    return edit.definition.url
            .replace('{sequence}', parsedArgs.sequence.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/{sequence}/edit'
*/
edit.get = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/{sequence}/edit'
*/
edit.head = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/{sequence}/edit'
*/
const editForm = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/{sequence}/edit'
*/
editForm.get = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/{sequence}/edit'
*/
editForm.head = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

edit.form = editForm

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/{sequence}'
*/
export const sequence = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sequence.url(args, options),
    method: 'get',
})

sequence.definition = {
    methods: ["get","head"],
    url: '/sequences/{sequence}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/{sequence}'
*/
sequence.url = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { sequence: args }
    }

    if (Array.isArray(args)) {
        args = {
            sequence: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        sequence: args.sequence,
    }

    return sequence.definition.url
            .replace('{sequence}', parsedArgs.sequence.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/{sequence}'
*/
sequence.get = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sequence.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/{sequence}'
*/
sequence.head = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: sequence.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/{sequence}'
*/
const sequenceForm = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sequence.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/{sequence}'
*/
sequenceForm.get = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sequence.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:17
* @route '/sequences/{sequence}'
*/
sequenceForm.head = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sequence.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

sequence.form = sequenceForm

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs/{run}'
*/
export const run = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: run.url(args, options),
    method: 'get',
})

run.definition = {
    methods: ["get","head"],
    url: '/sequences/runs/{run}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs/{run}'
*/
run.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return run.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs/{run}'
*/
run.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: run.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs/{run}'
*/
run.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: run.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs/{run}'
*/
const runForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: run.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs/{run}'
*/
runForm.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: run.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs/{run}'
*/
runForm.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: run.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

run.form = runForm

/**
* @see \Domain\Sequences\Http\Controllers\DefineSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/DefineSequenceController.php:18
* @route '/sequences/create'
*/
export const defineSequence = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: defineSequence.url(options),
    method: 'post',
})

defineSequence.definition = {
    methods: ["post"],
    url: '/sequences/create',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Sequences\Http\Controllers\DefineSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/DefineSequenceController.php:18
* @route '/sequences/create'
*/
defineSequence.url = (options?: RouteQueryOptions) => {
    return defineSequence.definition.url + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\DefineSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/DefineSequenceController.php:18
* @route '/sequences/create'
*/
defineSequence.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: defineSequence.url(options),
    method: 'post',
})

/**
* @see \Domain\Sequences\Http\Controllers\DefineSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/DefineSequenceController.php:18
* @route '/sequences/create'
*/
const defineSequenceForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: defineSequence.url(options),
    method: 'post',
})

/**
* @see \Domain\Sequences\Http\Controllers\DefineSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/DefineSequenceController.php:18
* @route '/sequences/create'
*/
defineSequenceForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: defineSequence.url(options),
    method: 'post',
})

defineSequence.form = defineSequenceForm

/**
* @see \Domain\Sequences\Http\Controllers\StartSequenceRunController::__invoke
* @see domain/Sequences/src/Http/Controllers/StartSequenceRunController.php:17
* @route '/sequences/{sequence}/runs'
*/
export const startRun = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startRun.url(args, options),
    method: 'post',
})

startRun.definition = {
    methods: ["post"],
    url: '/sequences/{sequence}/runs',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Sequences\Http\Controllers\StartSequenceRunController::__invoke
* @see domain/Sequences/src/Http/Controllers/StartSequenceRunController.php:17
* @route '/sequences/{sequence}/runs'
*/
startRun.url = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { sequence: args }
    }

    if (Array.isArray(args)) {
        args = {
            sequence: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        sequence: args.sequence,
    }

    return startRun.definition.url
            .replace('{sequence}', parsedArgs.sequence.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\StartSequenceRunController::__invoke
* @see domain/Sequences/src/Http/Controllers/StartSequenceRunController.php:17
* @route '/sequences/{sequence}/runs'
*/
startRun.post = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startRun.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Sequences\Http\Controllers\StartSequenceRunController::__invoke
* @see domain/Sequences/src/Http/Controllers/StartSequenceRunController.php:17
* @route '/sequences/{sequence}/runs'
*/
const startRunForm = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: startRun.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Sequences\Http\Controllers\StartSequenceRunController::__invoke
* @see domain/Sequences/src/Http/Controllers/StartSequenceRunController.php:17
* @route '/sequences/{sequence}/runs'
*/
startRunForm.post = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: startRun.url(args, options),
    method: 'post',
})

startRun.form = startRunForm

/**
* @see \Domain\Sequences\Http\Controllers\ChangeSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/ChangeSequenceController.php:18
* @route '/sequences/{sequence}'
*/
export const changeSequence = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: changeSequence.url(args, options),
    method: 'patch',
})

changeSequence.definition = {
    methods: ["patch"],
    url: '/sequences/{sequence}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \Domain\Sequences\Http\Controllers\ChangeSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/ChangeSequenceController.php:18
* @route '/sequences/{sequence}'
*/
changeSequence.url = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { sequence: args }
    }

    if (Array.isArray(args)) {
        args = {
            sequence: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        sequence: args.sequence,
    }

    return changeSequence.definition.url
            .replace('{sequence}', parsedArgs.sequence.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\ChangeSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/ChangeSequenceController.php:18
* @route '/sequences/{sequence}'
*/
changeSequence.patch = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: changeSequence.url(args, options),
    method: 'patch',
})

/**
* @see \Domain\Sequences\Http\Controllers\ChangeSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/ChangeSequenceController.php:18
* @route '/sequences/{sequence}'
*/
const changeSequenceForm = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: changeSequence.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Domain\Sequences\Http\Controllers\ChangeSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/ChangeSequenceController.php:18
* @route '/sequences/{sequence}'
*/
changeSequenceForm.patch = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: changeSequence.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

changeSequence.form = changeSequenceForm

const sequences = {
    index: Object.assign(index, index),
    new: Object.assign(newMethod, newMethod),
    runs: Object.assign(runs, runs),
    edit: Object.assign(edit, edit),
    sequence: Object.assign(sequence, sequence),
    run: Object.assign(run, run),
    defineSequence: Object.assign(defineSequence, defineSequence),
    startRun: Object.assign(startRun, startRun),
    changeSequence: Object.assign(changeSequence, changeSequence),
}

export default sequences