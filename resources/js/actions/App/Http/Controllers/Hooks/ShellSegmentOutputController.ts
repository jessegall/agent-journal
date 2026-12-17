import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\ShellSegmentOutputController::__invoke
* @route '/shell-segments/{segment}/output'
*/
const ShellSegmentOutputController = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShellSegmentOutputController.url(args, options),
    method: 'post',
})

ShellSegmentOutputController.definition = {
    methods: ["post"],
    url: '/shell-segments/{segment}/output',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\ShellSegmentOutputController::__invoke
* @route '/shell-segments/{segment}/output'
*/
ShellSegmentOutputController.url = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ShellSegmentOutputController.definition.url
            .replace('{segment}', parsedArgs.segment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\ShellSegmentOutputController::__invoke
* @route '/shell-segments/{segment}/output'
*/
ShellSegmentOutputController.post = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShellSegmentOutputController.url(args, options),
    method: 'post',
})

export default ShellSegmentOutputController