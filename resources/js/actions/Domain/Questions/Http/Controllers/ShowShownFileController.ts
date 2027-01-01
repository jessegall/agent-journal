import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Questions\Http\Controllers\ShowShownFileController::__invoke
* @route '/questions/{question}/shown/{version}/{position}'
*/
const ShowShownFileController = (args: { question: string | number, version: string | number, position: string | number } | [question: string | number, version: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowShownFileController.url(args, options),
    method: 'get',
})

ShowShownFileController.definition = {
    methods: ["get","head"],
    url: '/questions/{question}/shown/{version}/{position}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Questions\Http\Controllers\ShowShownFileController::__invoke
* @route '/questions/{question}/shown/{version}/{position}'
*/
ShowShownFileController.url = (args: { question: string | number, version: string | number, position: string | number } | [question: string | number, version: string | number, position: string | number ], options?: RouteQueryOptions) => {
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

    return ShowShownFileController.definition.url
            .replace('{question}', parsedArgs.question.toString())
            .replace('{version}', parsedArgs.version.toString())
            .replace('{position}', parsedArgs.position.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Questions\Http\Controllers\ShowShownFileController::__invoke
* @route '/questions/{question}/shown/{version}/{position}'
*/
ShowShownFileController.get = (args: { question: string | number, version: string | number, position: string | number } | [question: string | number, version: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowShownFileController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Questions\Http\Controllers\ShowShownFileController::__invoke
* @route '/questions/{question}/shown/{version}/{position}'
*/
ShowShownFileController.head = (args: { question: string | number, version: string | number, position: string | number } | [question: string | number, version: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowShownFileController.url(args, options),
    method: 'head',
})

export default ShowShownFileController