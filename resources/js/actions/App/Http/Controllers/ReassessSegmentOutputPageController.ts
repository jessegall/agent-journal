import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ReassessSegmentOutputPageController::__invoke
* @see app/Http/Controllers/ReassessSegmentOutputPageController.php:16
* @route '/processes/segments/{segment}/result/replay'
*/
const ReassessSegmentOutputPageController = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReassessSegmentOutputPageController.url(args, options),
    method: 'post',
})

ReassessSegmentOutputPageController.definition = {
    methods: ["post"],
    url: '/processes/segments/{segment}/result/replay',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ReassessSegmentOutputPageController::__invoke
* @see app/Http/Controllers/ReassessSegmentOutputPageController.php:16
* @route '/processes/segments/{segment}/result/replay'
*/
ReassessSegmentOutputPageController.url = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ReassessSegmentOutputPageController.definition.url
            .replace('{segment}', parsedArgs.segment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ReassessSegmentOutputPageController::__invoke
* @see app/Http/Controllers/ReassessSegmentOutputPageController.php:16
* @route '/processes/segments/{segment}/result/replay'
*/
ReassessSegmentOutputPageController.post = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReassessSegmentOutputPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReassessSegmentOutputPageController::__invoke
* @see app/Http/Controllers/ReassessSegmentOutputPageController.php:16
* @route '/processes/segments/{segment}/result/replay'
*/
const ReassessSegmentOutputPageControllerForm = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReassessSegmentOutputPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReassessSegmentOutputPageController::__invoke
* @see app/Http/Controllers/ReassessSegmentOutputPageController.php:16
* @route '/processes/segments/{segment}/result/replay'
*/
ReassessSegmentOutputPageControllerForm.post = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReassessSegmentOutputPageController.url(args, options),
    method: 'post',
})

ReassessSegmentOutputPageController.form = ReassessSegmentOutputPageControllerForm

export default ReassessSegmentOutputPageController