import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\ConfirmProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/ConfirmProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/confirm'
*/
const ConfirmProjectExportAttemptController = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfirmProjectExportAttemptController.url(args, options),
    method: 'post',
})

ConfirmProjectExportAttemptController.definition = {
    methods: ["post"],
    url: '/connections/projects/folder-attempts/{attempt}/confirm',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\ConfirmProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/ConfirmProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/confirm'
*/
ConfirmProjectExportAttemptController.url = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ConfirmProjectExportAttemptController.definition.url
            .replace('{attempt}', parsedArgs.attempt.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\ConfirmProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/ConfirmProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/confirm'
*/
ConfirmProjectExportAttemptController.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfirmProjectExportAttemptController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ConfirmProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/ConfirmProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/confirm'
*/
const ConfirmProjectExportAttemptControllerForm = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConfirmProjectExportAttemptController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ConfirmProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/ConfirmProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/confirm'
*/
ConfirmProjectExportAttemptControllerForm.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConfirmProjectExportAttemptController.url(args, options),
    method: 'post',
})

ConfirmProjectExportAttemptController.form = ConfirmProjectExportAttemptControllerForm

export default ConfirmProjectExportAttemptController