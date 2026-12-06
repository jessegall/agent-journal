import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\ConfirmProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/ConfirmProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/confirm'
*/
export const confirm = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: confirm.url(args, options),
    method: 'post',
})

confirm.definition = {
    methods: ["post"],
    url: '/connections/projects/folder-attempts/{attempt}/confirm',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\ConfirmProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/ConfirmProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/confirm'
*/
confirm.url = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return confirm.definition.url
            .replace('{attempt}', parsedArgs.attempt.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\ConfirmProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/ConfirmProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/confirm'
*/
confirm.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: confirm.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ConfirmProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/ConfirmProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/confirm'
*/
const confirmForm = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: confirm.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ConfirmProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/ConfirmProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/confirm'
*/
confirmForm.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: confirm.url(args, options),
    method: 'post',
})

confirm.form = confirmForm

/**
* @see \App\Http\Controllers\Connections\CancelProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/CancelProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/cancel'
*/
export const cancel = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancel.url(args, options),
    method: 'post',
})

cancel.definition = {
    methods: ["post"],
    url: '/connections/projects/folder-attempts/{attempt}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\CancelProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/CancelProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/cancel'
*/
cancel.url = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return cancel.definition.url
            .replace('{attempt}', parsedArgs.attempt.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\CancelProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/CancelProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/cancel'
*/
cancel.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancel.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\CancelProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/CancelProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/cancel'
*/
const cancelForm = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancel.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\CancelProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/CancelProjectExportAttemptController.php:19
* @route '/connections/projects/folder-attempts/{attempt}/cancel'
*/
cancelForm.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancel.url(args, options),
    method: 'post',
})

cancel.form = cancelForm

const folderAttempts = {
    confirm: Object.assign(confirm, confirm),
    cancel: Object.assign(cancel, cancel),
}

export default folderAttempts