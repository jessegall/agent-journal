import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\ReleaseStopHoldController::__invoke
* @see app/Http/Controllers/Agents/ReleaseStopHoldController.php:17
* @route '/agents/{agent}/stop-holds/{hold}/release'
*/
const ReleaseStopHoldController = (args: { agent: string | number, hold: string | number } | [agent: string | number, hold: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReleaseStopHoldController.url(args, options),
    method: 'post',
})

ReleaseStopHoldController.definition = {
    methods: ["post"],
    url: '/agents/{agent}/stop-holds/{hold}/release',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\ReleaseStopHoldController::__invoke
* @see app/Http/Controllers/Agents/ReleaseStopHoldController.php:17
* @route '/agents/{agent}/stop-holds/{hold}/release'
*/
ReleaseStopHoldController.url = (args: { agent: string | number, hold: string | number } | [agent: string | number, hold: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            agent: args[0],
            hold: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        agent: args.agent,
        hold: args.hold,
    }

    return ReleaseStopHoldController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace('{hold}', parsedArgs.hold.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\ReleaseStopHoldController::__invoke
* @see app/Http/Controllers/Agents/ReleaseStopHoldController.php:17
* @route '/agents/{agent}/stop-holds/{hold}/release'
*/
ReleaseStopHoldController.post = (args: { agent: string | number, hold: string | number } | [agent: string | number, hold: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReleaseStopHoldController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ReleaseStopHoldController::__invoke
* @see app/Http/Controllers/Agents/ReleaseStopHoldController.php:17
* @route '/agents/{agent}/stop-holds/{hold}/release'
*/
const ReleaseStopHoldControllerForm = (args: { agent: string | number, hold: string | number } | [agent: string | number, hold: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReleaseStopHoldController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ReleaseStopHoldController::__invoke
* @see app/Http/Controllers/Agents/ReleaseStopHoldController.php:17
* @route '/agents/{agent}/stop-holds/{hold}/release'
*/
ReleaseStopHoldControllerForm.post = (args: { agent: string | number, hold: string | number } | [agent: string | number, hold: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReleaseStopHoldController.url(args, options),
    method: 'post',
})

ReleaseStopHoldController.form = ReleaseStopHoldControllerForm

export default ReleaseStopHoldController