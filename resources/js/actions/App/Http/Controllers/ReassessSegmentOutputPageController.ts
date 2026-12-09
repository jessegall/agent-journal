import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ReassessSegmentOutputPageController::__invoke
* @see app/Http/Controllers/ReassessSegmentOutputPageController.php:16
* @route '/processes/runs/{run}/segments/{segment}/result/replay'
*/
const ReassessSegmentOutputPageController = (args: { run: string | number, segment: string | number } | [run: string | number, segment: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReassessSegmentOutputPageController.url(args, options),
    method: 'post',
})

ReassessSegmentOutputPageController.definition = {
    methods: ["post"],
    url: '/processes/runs/{run}/segments/{segment}/result/replay',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ReassessSegmentOutputPageController::__invoke
* @see app/Http/Controllers/ReassessSegmentOutputPageController.php:16
* @route '/processes/runs/{run}/segments/{segment}/result/replay'
*/
ReassessSegmentOutputPageController.url = (args: { run: string | number, segment: string | number } | [run: string | number, segment: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            run: args[0],
            segment: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
        segment: args.segment,
    }

    return ReassessSegmentOutputPageController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace('{segment}', parsedArgs.segment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ReassessSegmentOutputPageController::__invoke
* @see app/Http/Controllers/ReassessSegmentOutputPageController.php:16
* @route '/processes/runs/{run}/segments/{segment}/result/replay'
*/
ReassessSegmentOutputPageController.post = (args: { run: string | number, segment: string | number } | [run: string | number, segment: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReassessSegmentOutputPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReassessSegmentOutputPageController::__invoke
* @see app/Http/Controllers/ReassessSegmentOutputPageController.php:16
* @route '/processes/runs/{run}/segments/{segment}/result/replay'
*/
const ReassessSegmentOutputPageControllerForm = (args: { run: string | number, segment: string | number } | [run: string | number, segment: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReassessSegmentOutputPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReassessSegmentOutputPageController::__invoke
* @see app/Http/Controllers/ReassessSegmentOutputPageController.php:16
* @route '/processes/runs/{run}/segments/{segment}/result/replay'
*/
ReassessSegmentOutputPageControllerForm.post = (args: { run: string | number, segment: string | number } | [run: string | number, segment: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReassessSegmentOutputPageController.url(args, options),
    method: 'post',
})

ReassessSegmentOutputPageController.form = ReassessSegmentOutputPageControllerForm

export default ReassessSegmentOutputPageController