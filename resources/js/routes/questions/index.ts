import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Questions\Http\Controllers\ShowShownFileController::__invoke
* @route '/questions/{question}/shown/{version}/{position}'
*/
export const shown = (args: { question: string | number, version: string | number, position: string | number } | [question: string | number, version: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: shown.url(args, options),
    method: 'get',
})

shown.definition = {
    methods: ["get","head"],
    url: '/questions/{question}/shown/{version}/{position}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Questions\Http\Controllers\ShowShownFileController::__invoke
* @route '/questions/{question}/shown/{version}/{position}'
*/
shown.url = (args: { question: string | number, version: string | number, position: string | number } | [question: string | number, version: string | number, position: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            question: args[0],
            version: args[1],
            position: args[2],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        question: args.question,
        version: args.version,
        position: args.position,
    }

    return shown.definition.url
            .replace('{question}', parsedArgs.question.toString())
            .replace('{version}', parsedArgs.version.toString())
            .replace('{position}', parsedArgs.position.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Questions\Http\Controllers\ShowShownFileController::__invoke
* @route '/questions/{question}/shown/{version}/{position}'
*/
shown.get = (args: { question: string | number, version: string | number, position: string | number } | [question: string | number, version: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: shown.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Questions\Http\Controllers\ShowShownFileController::__invoke
* @route '/questions/{question}/shown/{version}/{position}'
*/
shown.head = (args: { question: string | number, version: string | number, position: string | number } | [question: string | number, version: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: shown.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/questions'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/questions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/questions'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/questions'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/questions'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/questions/{question}'
*/
export const show = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/questions/{question}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/questions/{question}'
*/
show.url = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { question: args }
    }

    if (Array.isArray(args)) {
        args = {
            question: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        question: args.question,
    }

    return show.definition.url
            .replace('{question}', parsedArgs.question.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/questions/{question}'
*/
show.get = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/questions/{question}'
*/
show.head = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const questions = {
    shown: Object.assign(shown, shown),
    index: Object.assign(index, index),
    show: Object.assign(show, show),
}

export default questions