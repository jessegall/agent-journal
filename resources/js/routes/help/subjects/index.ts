import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/help/subjects/{subject}/{page}'
*/
export const show = (args: { subject: string | number, page: string | number } | [subject: string | number, page: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/help/subjects/{subject}/{page}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/help/subjects/{subject}/{page}'
*/
show.url = (args: { subject: string | number, page: string | number } | [subject: string | number, page: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            subject: args[0],
            page: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        subject: args.subject,
        page: args.page,
    }

    return show.definition.url
            .replace('{subject}', parsedArgs.subject.toString())
            .replace('{page}', parsedArgs.page.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/help/subjects/{subject}/{page}'
*/
show.get = (args: { subject: string | number, page: string | number } | [subject: string | number, page: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/help/subjects/{subject}/{page}'
*/
show.head = (args: { subject: string | number, page: string | number } | [subject: string | number, page: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const subjects = {
    show: Object.assign(show, show),
}

export default subjects