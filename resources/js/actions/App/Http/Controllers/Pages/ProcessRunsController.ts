import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runs
* @see app/Http/Controllers/Pages/ProcessRunsController.php:18
* @route '/processes/runs'
*/
export const runs = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: runs.url(options),
    method: 'get',
})

runs.definition = {
    methods: ["get","head"],
    url: '/processes/runs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runs
* @see app/Http/Controllers/Pages/ProcessRunsController.php:18
* @route '/processes/runs'
*/
runs.url = (options?: RouteQueryOptions) => {
    return runs.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runs
* @see app/Http/Controllers/Pages/ProcessRunsController.php:18
* @route '/processes/runs'
*/
runs.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: runs.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runs
* @see app/Http/Controllers/Pages/ProcessRunsController.php:18
* @route '/processes/runs'
*/
runs.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: runs.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runs
* @see app/Http/Controllers/Pages/ProcessRunsController.php:18
* @route '/processes/runs'
*/
const runsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: runs.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runs
* @see app/Http/Controllers/Pages/ProcessRunsController.php:18
* @route '/processes/runs'
*/
runsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: runs.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runs
* @see app/Http/Controllers/Pages/ProcessRunsController.php:18
* @route '/processes/runs'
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
* @see \App\Http\Controllers\Pages\ProcessRunsController::run
* @see app/Http/Controllers/Pages/ProcessRunsController.php:23
* @route '/processes/runs/{run}'
*/
export const run = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: run.url(args, options),
    method: 'get',
})

run.definition = {
    methods: ["get","head"],
    url: '/processes/runs/{run}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::run
* @see app/Http/Controllers/Pages/ProcessRunsController.php:23
* @route '/processes/runs/{run}'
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
* @see \App\Http\Controllers\Pages\ProcessRunsController::run
* @see app/Http/Controllers/Pages/ProcessRunsController.php:23
* @route '/processes/runs/{run}'
*/
run.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: run.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::run
* @see app/Http/Controllers/Pages/ProcessRunsController.php:23
* @route '/processes/runs/{run}'
*/
run.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: run.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::run
* @see app/Http/Controllers/Pages/ProcessRunsController.php:23
* @route '/processes/runs/{run}'
*/
const runForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: run.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::run
* @see app/Http/Controllers/Pages/ProcessRunsController.php:23
* @route '/processes/runs/{run}'
*/
runForm.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: run.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::run
* @see app/Http/Controllers/Pages/ProcessRunsController.php:23
* @route '/processes/runs/{run}'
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
* @see \App\Http\Controllers\Pages\ProcessRunsController::outcome
* @see app/Http/Controllers/Pages/ProcessRunsController.php:28
* @route '/processes/runs/{run}/outcome'
*/
export const outcome = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: outcome.url(args, options),
    method: 'get',
})

outcome.definition = {
    methods: ["get","head"],
    url: '/processes/runs/{run}/outcome',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::outcome
* @see app/Http/Controllers/Pages/ProcessRunsController.php:28
* @route '/processes/runs/{run}/outcome'
*/
outcome.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return outcome.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::outcome
* @see app/Http/Controllers/Pages/ProcessRunsController.php:28
* @route '/processes/runs/{run}/outcome'
*/
outcome.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: outcome.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::outcome
* @see app/Http/Controllers/Pages/ProcessRunsController.php:28
* @route '/processes/runs/{run}/outcome'
*/
outcome.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: outcome.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::outcome
* @see app/Http/Controllers/Pages/ProcessRunsController.php:28
* @route '/processes/runs/{run}/outcome'
*/
const outcomeForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: outcome.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::outcome
* @see app/Http/Controllers/Pages/ProcessRunsController.php:28
* @route '/processes/runs/{run}/outcome'
*/
outcomeForm.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: outcome.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::outcome
* @see app/Http/Controllers/Pages/ProcessRunsController.php:28
* @route '/processes/runs/{run}/outcome'
*/
outcomeForm.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: outcome.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

outcome.form = outcomeForm

const ProcessRunsController = { runs, run, outcome }

export default ProcessRunsController