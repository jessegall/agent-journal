import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::index
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:20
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
* @see \Domain\Sequences\Http\Controllers\SequencesController::index
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:20
* @route '/sequences'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::index
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:20
* @route '/sequences'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::index
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:20
* @route '/sequences'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::index
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:20
* @route '/sequences'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::index
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:20
* @route '/sequences'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::index
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:20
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
* @see \Domain\Sequences\Http\Controllers\SequencesController::create
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:30
* @route '/sequences/new'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/sequences/new',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::create
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:30
* @route '/sequences/new'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::create
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:30
* @route '/sequences/new'
*/
create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::create
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:30
* @route '/sequences/new'
*/
create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::create
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:30
* @route '/sequences/new'
*/
const createForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::create
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:30
* @route '/sequences/new'
*/
createForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::create
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:30
* @route '/sequences/new'
*/
createForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

create.form = createForm

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::runs
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:40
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
* @see \Domain\Sequences\Http\Controllers\SequencesController::runs
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:40
* @route '/sequences/runs'
*/
runs.url = (options?: RouteQueryOptions) => {
    return runs.definition.url + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::runs
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:40
* @route '/sequences/runs'
*/
runs.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: runs.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::runs
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:40
* @route '/sequences/runs'
*/
runs.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: runs.url(options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::runs
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:40
* @route '/sequences/runs'
*/
const runsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: runs.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::runs
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:40
* @route '/sequences/runs'
*/
runsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: runs.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::runs
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:40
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
* @see \Domain\Sequences\Http\Controllers\SequencesController::edit
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:35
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
* @see \Domain\Sequences\Http\Controllers\SequencesController::edit
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:35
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
* @see \Domain\Sequences\Http\Controllers\SequencesController::edit
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:35
* @route '/sequences/{sequence}/edit'
*/
edit.get = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::edit
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:35
* @route '/sequences/{sequence}/edit'
*/
edit.head = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::edit
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:35
* @route '/sequences/{sequence}/edit'
*/
const editForm = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::edit
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:35
* @route '/sequences/{sequence}/edit'
*/
editForm.get = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::edit
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:35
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
* @see \Domain\Sequences\Http\Controllers\SequencesController::show
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:25
* @route '/sequences/{sequence}'
*/
export const show = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/sequences/{sequence}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::show
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:25
* @route '/sequences/{sequence}'
*/
show.url = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{sequence}', parsedArgs.sequence.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::show
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:25
* @route '/sequences/{sequence}'
*/
show.get = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::show
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:25
* @route '/sequences/{sequence}'
*/
show.head = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::show
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:25
* @route '/sequences/{sequence}'
*/
const showForm = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::show
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:25
* @route '/sequences/{sequence}'
*/
showForm.get = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::show
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:25
* @route '/sequences/{sequence}'
*/
showForm.head = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::run
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:45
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
* @see \Domain\Sequences\Http\Controllers\SequencesController::run
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:45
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
* @see \Domain\Sequences\Http\Controllers\SequencesController::run
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:45
* @route '/sequences/runs/{run}'
*/
run.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: run.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::run
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:45
* @route '/sequences/runs/{run}'
*/
run.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: run.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::run
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:45
* @route '/sequences/runs/{run}'
*/
const runForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: run.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::run
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:45
* @route '/sequences/runs/{run}'
*/
runForm.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: run.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::run
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:45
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

const SequencesController = { index, create, runs, edit, show, run }

export default SequencesController