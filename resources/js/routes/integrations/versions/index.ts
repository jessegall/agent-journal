import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\UndoIntegrationVersionController::__invoke
* @route '/integrations/{integration}/versions/{version}/undo'
*/
export const undo = (args: { integration: string | number, version: string | number } | [integration: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: undo.url(args, options),
    method: 'post',
})

undo.definition = {
    methods: ["post"],
    url: '/integrations/{integration}/versions/{version}/undo',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\UndoIntegrationVersionController::__invoke
* @route '/integrations/{integration}/versions/{version}/undo'
*/
undo.url = (args: { integration: string | number, version: string | number } | [integration: string | number, version: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            integration: args[0],
            version: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        integration: args.integration,
        version: args.version,
    }

    return undo.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace('{version}', parsedArgs.version.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\UndoIntegrationVersionController::__invoke
* @route '/integrations/{integration}/versions/{version}/undo'
*/
undo.post = (args: { integration: string | number, version: string | number } | [integration: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: undo.url(args, options),
    method: 'post',
})

const versions = {
    undo: Object.assign(undo, undo),
}

export default versions