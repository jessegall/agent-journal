import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\CancelProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/CancelProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/cancel'
*/
const CancelProjectExportAttemptController = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelProjectExportAttemptController.url(args, options),
    method: 'post',
})

CancelProjectExportAttemptController.definition = {
    methods: ["post"],
    url: '/connections/projects/folder-attempts/{attempt}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\CancelProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/CancelProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/cancel'
*/
CancelProjectExportAttemptController.url = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { attempt: args }
    }

    if (Array.isArray(args)) {
        args = {
            attempt: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        attempt: args.attempt,
    }

    return CancelProjectExportAttemptController.definition.url
            .replace('{attempt}', parsedArgs.attempt.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\CancelProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/CancelProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/cancel'
*/
CancelProjectExportAttemptController.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelProjectExportAttemptController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\CancelProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/CancelProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/cancel'
*/
const CancelProjectExportAttemptControllerForm = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelProjectExportAttemptController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\CancelProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/CancelProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/cancel'
*/
CancelProjectExportAttemptControllerForm.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelProjectExportAttemptController.url(args, options),
    method: 'post',
})

CancelProjectExportAttemptController.form = CancelProjectExportAttemptControllerForm

export default CancelProjectExportAttemptController