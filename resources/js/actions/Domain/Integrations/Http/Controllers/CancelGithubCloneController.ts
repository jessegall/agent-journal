import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubCloneController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubCloneController.php:16
* @route '/integrations/github/imports/{import}/cancel'
*/
const CancelGithubCloneController = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelGithubCloneController.url(args, options),
    method: 'post',
})

CancelGithubCloneController.definition = {
    methods: ["post"],
    url: '/integrations/github/imports/{import}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubCloneController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubCloneController.php:16
* @route '/integrations/github/imports/{import}/cancel'
*/
CancelGithubCloneController.url = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { import: args }
    }

    if (Array.isArray(args)) {
        args = {
            import: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        import: args.import,
    }

    return CancelGithubCloneController.definition.url
            .replace('{import}', parsedArgs.import.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubCloneController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubCloneController.php:16
* @route '/integrations/github/imports/{import}/cancel'
*/
CancelGithubCloneController.post = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelGithubCloneController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubCloneController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubCloneController.php:16
* @route '/integrations/github/imports/{import}/cancel'
*/
const CancelGithubCloneControllerForm = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelGithubCloneController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubCloneController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubCloneController.php:16
* @route '/integrations/github/imports/{import}/cancel'
*/
CancelGithubCloneControllerForm.post = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelGithubCloneController.url(args, options),
    method: 'post',
})

CancelGithubCloneController.form = CancelGithubCloneControllerForm

export default CancelGithubCloneController