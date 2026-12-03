import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\VerifyRestoredOutputPageController::__invoke
* @see app/Http/Controllers/VerifyRestoredOutputPageController.php:19
* @route '/processes/runs/{run}/restored-output-check'
*/
const VerifyRestoredOutputPageController = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: VerifyRestoredOutputPageController.url(args, options),
    method: 'post',
})

VerifyRestoredOutputPageController.definition = {
    methods: ["post"],
    url: '/processes/runs/{run}/restored-output-check',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\VerifyRestoredOutputPageController::__invoke
* @see app/Http/Controllers/VerifyRestoredOutputPageController.php:19
* @route '/processes/runs/{run}/restored-output-check'
*/
VerifyRestoredOutputPageController.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return VerifyRestoredOutputPageController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\VerifyRestoredOutputPageController::__invoke
* @see app/Http/Controllers/VerifyRestoredOutputPageController.php:19
* @route '/processes/runs/{run}/restored-output-check'
*/
VerifyRestoredOutputPageController.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: VerifyRestoredOutputPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\VerifyRestoredOutputPageController::__invoke
* @see app/Http/Controllers/VerifyRestoredOutputPageController.php:19
* @route '/processes/runs/{run}/restored-output-check'
*/
const VerifyRestoredOutputPageControllerForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: VerifyRestoredOutputPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\VerifyRestoredOutputPageController::__invoke
* @see app/Http/Controllers/VerifyRestoredOutputPageController.php:19
* @route '/processes/runs/{run}/restored-output-check'
*/
VerifyRestoredOutputPageControllerForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: VerifyRestoredOutputPageController.url(args, options),
    method: 'post',
})

VerifyRestoredOutputPageController.form = VerifyRestoredOutputPageControllerForm

export default VerifyRestoredOutputPageController