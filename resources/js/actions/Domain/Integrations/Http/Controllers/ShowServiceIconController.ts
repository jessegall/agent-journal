import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ShowServiceIconController::__invoke
* @route '/integrations/icons/{icon}'
*/
const ShowServiceIconController = (args: { icon: string | number } | [icon: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowServiceIconController.url(args, options),
    method: 'get',
})

ShowServiceIconController.definition = {
    methods: ["get","head"],
    url: '/integrations/icons/{icon}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\ShowServiceIconController::__invoke
* @route '/integrations/icons/{icon}'
*/
ShowServiceIconController.url = (args: { icon: string | number } | [icon: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { icon: args }
    }

    if (Array.isArray(args)) {
        args = {
            icon: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        icon: args.icon,
    }

    return ShowServiceIconController.definition.url
            .replace('{icon}', parsedArgs.icon.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ShowServiceIconController::__invoke
* @route '/integrations/icons/{icon}'
*/
ShowServiceIconController.get = (args: { icon: string | number } | [icon: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowServiceIconController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\ShowServiceIconController::__invoke
* @route '/integrations/icons/{icon}'
*/
ShowServiceIconController.head = (args: { icon: string | number } | [icon: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowServiceIconController.url(args, options),
    method: 'head',
})

export default ShowServiceIconController