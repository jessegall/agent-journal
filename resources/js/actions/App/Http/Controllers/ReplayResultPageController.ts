import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ReplayResultPageController::__invoke
* @see app/Http/Controllers/ReplayResultPageController.php:16
* @route '/processes/segments/{segment}/result/replay'
*/
const ReplayResultPageController = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReplayResultPageController.url(args, options),
    method: 'post',
})

ReplayResultPageController.definition = {
    methods: ["post"],
    url: '/processes/segments/{segment}/result/replay',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ReplayResultPageController::__invoke
* @see app/Http/Controllers/ReplayResultPageController.php:16
* @route '/processes/segments/{segment}/result/replay'
*/
ReplayResultPageController.url = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { segment: args }
    }

    if (Array.isArray(args)) {
        args = {
            segment: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        segment: args.segment,
    }

    return ReplayResultPageController.definition.url
            .replace('{segment}', parsedArgs.segment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ReplayResultPageController::__invoke
* @see app/Http/Controllers/ReplayResultPageController.php:16
* @route '/processes/segments/{segment}/result/replay'
*/
ReplayResultPageController.post = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReplayResultPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReplayResultPageController::__invoke
* @see app/Http/Controllers/ReplayResultPageController.php:16
* @route '/processes/segments/{segment}/result/replay'
*/
const ReplayResultPageControllerForm = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReplayResultPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReplayResultPageController::__invoke
* @see app/Http/Controllers/ReplayResultPageController.php:16
* @route '/processes/segments/{segment}/result/replay'
*/
ReplayResultPageControllerForm.post = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReplayResultPageController.url(args, options),
    method: 'post',
})

ReplayResultPageController.form = ReplayResultPageControllerForm

export default ReplayResultPageController