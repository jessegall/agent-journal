import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults, validateParameters } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\RunReaderActionController::__invoke
* @see Http/Controllers/RunReaderActionController.php:39
* @route '/actions/{command}/{target?}'
*/
const RunReaderActionController = (args: { command: string | number, target?: string | number } | [command: string | number, target: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RunReaderActionController.url(args, options),
    method: 'post',
})

RunReaderActionController.definition = {
    methods: ["post"],
    url: '/actions/{command}/{target?}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RunReaderActionController::__invoke
* @see Http/Controllers/RunReaderActionController.php:39
* @route '/actions/{command}/{target?}'
*/
RunReaderActionController.url = (args: { command: string | number, target?: string | number } | [command: string | number, target: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            command: args[0],
            target: args[1],
        }
    }

    args = applyUrlDefaults(args)

    validateParameters(args, [
        "target",
    ])

    const parsedArgs = {
        command: args.command,
        target: args.target,
    }

    return RunReaderActionController.definition.url
            .replace('{command}', parsedArgs.command.toString())
            .replace('{target?}', parsedArgs.target?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RunReaderActionController::__invoke
* @see Http/Controllers/RunReaderActionController.php:39
* @route '/actions/{command}/{target?}'
*/
RunReaderActionController.post = (args: { command: string | number, target?: string | number } | [command: string | number, target: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RunReaderActionController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RunReaderActionController::__invoke
* @see Http/Controllers/RunReaderActionController.php:39
* @route '/actions/{command}/{target?}'
*/
const RunReaderActionControllerForm = (args: { command: string | number, target?: string | number } | [command: string | number, target: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RunReaderActionController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RunReaderActionController::__invoke
* @see Http/Controllers/RunReaderActionController.php:39
* @route '/actions/{command}/{target?}'
*/
RunReaderActionControllerForm.post = (args: { command: string | number, target?: string | number } | [command: string | number, target: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RunReaderActionController.url(args, options),
    method: 'post',
})

RunReaderActionController.form = RunReaderActionControllerForm

export default RunReaderActionController