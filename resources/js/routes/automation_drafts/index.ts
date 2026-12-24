import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/automations/{draft}/draft'
*/
export const show = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/automations/{draft}/draft',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/automations/{draft}/draft'
*/
show.url = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { draft: args }
    }

    if (Array.isArray(args)) {
        args = {
            draft: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        draft: args.draft,
    }

    return show.definition.url
            .replace('{draft}', parsedArgs.draft.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/automations/{draft}/draft'
*/
show.get = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/automations/{draft}/draft'
*/
show.head = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const automation_drafts = {
    show: Object.assign(show, show),
}

export default automation_drafts