import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\ShellLineReportController::__invoke
* @route '/shell-segments/line'
*/
export const line = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: line.url(options),
    method: 'post',
})

line.definition = {
    methods: ["post"],
    url: '/shell-segments/line',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\ShellLineReportController::__invoke
* @route '/shell-segments/line'
*/
line.url = (options?: RouteQueryOptions) => {
    return line.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\ShellLineReportController::__invoke
* @route '/shell-segments/line'
*/
line.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: line.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\ShellSegmentOutputController::__invoke
* @route '/shell-segments/{segment}/output'
*/
export const output = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: output.url(args, options),
    method: 'post',
})

output.definition = {
    methods: ["post"],
    url: '/shell-segments/{segment}/output',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\ShellSegmentOutputController::__invoke
* @route '/shell-segments/{segment}/output'
*/
output.url = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return output.definition.url
            .replace('{segment}', parsedArgs.segment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\ShellSegmentOutputController::__invoke
* @route '/shell-segments/{segment}/output'
*/
output.post = (args: { segment: string | number } | [segment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: output.url(args, options),
    method: 'post',
})

const shellSegments = {
    output: Object.assign(output, output),
}

export default shellSegments