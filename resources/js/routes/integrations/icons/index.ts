import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ShowServiceIconController::__invoke
* @route '/integrations/icons/{icon}'
*/
export const show = (args: { icon: string | number } | [icon: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/integrations/icons/{icon}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\ShowServiceIconController::__invoke
* @route '/integrations/icons/{icon}'
*/
show.url = (args: { icon: string | number } | [icon: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{icon}', parsedArgs.icon.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ShowServiceIconController::__invoke
* @route '/integrations/icons/{icon}'
*/
show.get = (args: { icon: string | number } | [icon: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\ShowServiceIconController::__invoke
* @route '/integrations/icons/{icon}'
*/
show.head = (args: { icon: string | number } | [icon: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const icons = {
    show: Object.assign(show, show),
}

export default icons