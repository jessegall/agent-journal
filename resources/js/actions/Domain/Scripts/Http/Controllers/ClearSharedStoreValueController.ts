import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\ClearSharedStoreValueController::__invoke
* @route '/scripts/{script}/store/{storeValue}/clear'
*/
const ClearSharedStoreValueController = (args: { script: string | number, storeValue: string | number } | [script: string | number, storeValue: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ClearSharedStoreValueController.url(args, options),
    method: 'post',
})

ClearSharedStoreValueController.definition = {
    methods: ["post"],
    url: '/scripts/{script}/store/{storeValue}/clear',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\ClearSharedStoreValueController::__invoke
* @route '/scripts/{script}/store/{storeValue}/clear'
*/
ClearSharedStoreValueController.url = (args: { script: string | number, storeValue: string | number } | [script: string | number, storeValue: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            script: args[0],
            storeValue: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        script: args.script,
        storeValue: args.storeValue,
    }

    return ClearSharedStoreValueController.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace('{storeValue}', parsedArgs.storeValue.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\ClearSharedStoreValueController::__invoke
* @route '/scripts/{script}/store/{storeValue}/clear'
*/
ClearSharedStoreValueController.post = (args: { script: string | number, storeValue: string | number } | [script: string | number, storeValue: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ClearSharedStoreValueController.url(args, options),
    method: 'post',
})

export default ClearSharedStoreValueController