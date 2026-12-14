import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\ClearScriptStoreController::__invoke
* @route '/scripts/{script}/store/clear'
*/
export const clear = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: clear.url(args, options),
    method: 'post',
})

clear.definition = {
    methods: ["post"],
    url: '/scripts/{script}/store/clear',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\ClearScriptStoreController::__invoke
* @route '/scripts/{script}/store/clear'
*/
clear.url = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { script: args }
    }

    if (Array.isArray(args)) {
        args = {
            script: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        script: args.script,
    }

    return clear.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\ClearScriptStoreController::__invoke
* @route '/scripts/{script}/store/clear'
*/
clear.post = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: clear.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\ClearSharedStoreValueController::__invoke
* @route '/scripts/{script}/store/{storeValue}/clear'
*/
export const clearShared = (args: { script: string | number, storeValue: string | number } | [script: string | number, storeValue: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: clearShared.url(args, options),
    method: 'post',
})

clearShared.definition = {
    methods: ["post"],
    url: '/scripts/{script}/store/{storeValue}/clear',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\ClearSharedStoreValueController::__invoke
* @route '/scripts/{script}/store/{storeValue}/clear'
*/
clearShared.url = (args: { script: string | number, storeValue: string | number } | [script: string | number, storeValue: string | number ], options?: RouteQueryOptions) => {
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

    return clearShared.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace('{storeValue}', parsedArgs.storeValue.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\ClearSharedStoreValueController::__invoke
* @route '/scripts/{script}/store/{storeValue}/clear'
*/
clearShared.post = (args: { script: string | number, storeValue: string | number } | [script: string | number, storeValue: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: clearShared.url(args, options),
    method: 'post',
})

const store = {
    clear: Object.assign(clear, clear),
    clearShared: Object.assign(clearShared, clearShared),
}

export default store