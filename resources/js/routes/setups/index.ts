import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Setups\ShowSetupController::__invoke
* @see Http/Controllers/Setups/ShowSetupController.php:15
* @route '/setups/{run}'
*/
export const show = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/setups/{run}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Setups\ShowSetupController::__invoke
* @see Http/Controllers/Setups/ShowSetupController.php:15
* @route '/setups/{run}'
*/
show.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return show.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\ShowSetupController::__invoke
* @see Http/Controllers/Setups/ShowSetupController.php:15
* @route '/setups/{run}'
*/
show.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setups\ShowSetupController::__invoke
* @see Http/Controllers/Setups/ShowSetupController.php:15
* @route '/setups/{run}'
*/
show.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Setups\ShowSetupController::__invoke
* @see Http/Controllers/Setups/ShowSetupController.php:15
* @route '/setups/{run}'
*/
const showForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setups\ShowSetupController::__invoke
* @see Http/Controllers/Setups/ShowSetupController.php:15
* @route '/setups/{run}'
*/
showForm.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setups\ShowSetupController::__invoke
* @see Http/Controllers/Setups/ShowSetupController.php:15
* @route '/setups/{run}'
*/
showForm.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\Setups\ChooseSetupActionController::__invoke
* @see Http/Controllers/Setups/ChooseSetupActionController.php:20
* @route '/setups/{run}/choices/{choice}'
*/
export const choose = (args: { run: string | number, choice: string | number } | [run: string | number, choice: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: choose.url(args, options),
    method: 'post',
})

choose.definition = {
    methods: ["post"],
    url: '/setups/{run}/choices/{choice}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\ChooseSetupActionController::__invoke
* @see Http/Controllers/Setups/ChooseSetupActionController.php:20
* @route '/setups/{run}/choices/{choice}'
*/
choose.url = (args: { run: string | number, choice: string | number } | [run: string | number, choice: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            run: args[0],
            choice: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
        choice: args.choice,
    }

    return choose.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace('{choice}', parsedArgs.choice.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\ChooseSetupActionController::__invoke
* @see Http/Controllers/Setups/ChooseSetupActionController.php:20
* @route '/setups/{run}/choices/{choice}'
*/
choose.post = (args: { run: string | number, choice: string | number } | [run: string | number, choice: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: choose.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ChooseSetupActionController::__invoke
* @see Http/Controllers/Setups/ChooseSetupActionController.php:20
* @route '/setups/{run}/choices/{choice}'
*/
const chooseForm = (args: { run: string | number, choice: string | number } | [run: string | number, choice: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: choose.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ChooseSetupActionController::__invoke
* @see Http/Controllers/Setups/ChooseSetupActionController.php:20
* @route '/setups/{run}/choices/{choice}'
*/
chooseForm.post = (args: { run: string | number, choice: string | number } | [run: string | number, choice: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: choose.url(args, options),
    method: 'post',
})

choose.form = chooseForm

/**
* @see \App\Http\Controllers\Setups\IssueSetupCommandLineController::__invoke
* @see Http/Controllers/Setups/IssueSetupCommandLineController.php:22
* @route '/setups/{run}/command-line'
*/
export const commandLine = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: commandLine.url(args, options),
    method: 'post',
})

commandLine.definition = {
    methods: ["post"],
    url: '/setups/{run}/command-line',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\IssueSetupCommandLineController::__invoke
* @see Http/Controllers/Setups/IssueSetupCommandLineController.php:22
* @route '/setups/{run}/command-line'
*/
commandLine.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return commandLine.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\IssueSetupCommandLineController::__invoke
* @see Http/Controllers/Setups/IssueSetupCommandLineController.php:22
* @route '/setups/{run}/command-line'
*/
commandLine.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: commandLine.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\IssueSetupCommandLineController::__invoke
* @see Http/Controllers/Setups/IssueSetupCommandLineController.php:22
* @route '/setups/{run}/command-line'
*/
const commandLineForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: commandLine.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\IssueSetupCommandLineController::__invoke
* @see Http/Controllers/Setups/IssueSetupCommandLineController.php:22
* @route '/setups/{run}/command-line'
*/
commandLineForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: commandLine.url(args, options),
    method: 'post',
})

commandLine.form = commandLineForm

/**
* @see \App\Http\Controllers\Setups\ConfirmSetupFolderController::__invoke
* @see Http/Controllers/Setups/ConfirmSetupFolderController.php:20
* @route '/setups/{run}/folder'
*/
export const folder = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: folder.url(args, options),
    method: 'post',
})

folder.definition = {
    methods: ["post"],
    url: '/setups/{run}/folder',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\ConfirmSetupFolderController::__invoke
* @see Http/Controllers/Setups/ConfirmSetupFolderController.php:20
* @route '/setups/{run}/folder'
*/
folder.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return folder.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\ConfirmSetupFolderController::__invoke
* @see Http/Controllers/Setups/ConfirmSetupFolderController.php:20
* @route '/setups/{run}/folder'
*/
folder.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: folder.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ConfirmSetupFolderController::__invoke
* @see Http/Controllers/Setups/ConfirmSetupFolderController.php:20
* @route '/setups/{run}/folder'
*/
const folderForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: folder.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ConfirmSetupFolderController::__invoke
* @see Http/Controllers/Setups/ConfirmSetupFolderController.php:20
* @route '/setups/{run}/folder'
*/
folderForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: folder.url(args, options),
    method: 'post',
})

folder.form = folderForm

/**
* @see \App\Http\Controllers\Setups\ChooseSetupFolderController::__invoke
* @see Http/Controllers/Setups/ChooseSetupFolderController.php:22
* @route '/setups/{run}/machine-folder'
*/
export const machineFolder = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: machineFolder.url(args, options),
    method: 'post',
})

machineFolder.definition = {
    methods: ["post"],
    url: '/setups/{run}/machine-folder',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\ChooseSetupFolderController::__invoke
* @see Http/Controllers/Setups/ChooseSetupFolderController.php:22
* @route '/setups/{run}/machine-folder'
*/
machineFolder.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return machineFolder.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\ChooseSetupFolderController::__invoke
* @see Http/Controllers/Setups/ChooseSetupFolderController.php:22
* @route '/setups/{run}/machine-folder'
*/
machineFolder.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: machineFolder.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ChooseSetupFolderController::__invoke
* @see Http/Controllers/Setups/ChooseSetupFolderController.php:22
* @route '/setups/{run}/machine-folder'
*/
const machineFolderForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: machineFolder.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ChooseSetupFolderController::__invoke
* @see Http/Controllers/Setups/ChooseSetupFolderController.php:22
* @route '/setups/{run}/machine-folder'
*/
machineFolderForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: machineFolder.url(args, options),
    method: 'post',
})

machineFolder.form = machineFolderForm

/**
* @see \App\Http\Controllers\Setups\ChooseSetupRepositoryController::__invoke
* @see Http/Controllers/Setups/ChooseSetupRepositoryController.php:20
* @route '/setups/{run}/repository'
*/
export const repository = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: repository.url(args, options),
    method: 'post',
})

repository.definition = {
    methods: ["post"],
    url: '/setups/{run}/repository',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\ChooseSetupRepositoryController::__invoke
* @see Http/Controllers/Setups/ChooseSetupRepositoryController.php:20
* @route '/setups/{run}/repository'
*/
repository.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return repository.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\ChooseSetupRepositoryController::__invoke
* @see Http/Controllers/Setups/ChooseSetupRepositoryController.php:20
* @route '/setups/{run}/repository'
*/
repository.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: repository.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ChooseSetupRepositoryController::__invoke
* @see Http/Controllers/Setups/ChooseSetupRepositoryController.php:20
* @route '/setups/{run}/repository'
*/
const repositoryForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: repository.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ChooseSetupRepositoryController::__invoke
* @see Http/Controllers/Setups/ChooseSetupRepositoryController.php:20
* @route '/setups/{run}/repository'
*/
repositoryForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: repository.url(args, options),
    method: 'post',
})

repository.form = repositoryForm

/**
* @see \App\Http\Controllers\Setups\OpenSetupController::__invoke
* @see Http/Controllers/Setups/OpenSetupController.php:20
* @route '/setups/{run}/open'
*/
export const open = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: open.url(args, options),
    method: 'post',
})

open.definition = {
    methods: ["post"],
    url: '/setups/{run}/open',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\OpenSetupController::__invoke
* @see Http/Controllers/Setups/OpenSetupController.php:20
* @route '/setups/{run}/open'
*/
open.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return open.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\OpenSetupController::__invoke
* @see Http/Controllers/Setups/OpenSetupController.php:20
* @route '/setups/{run}/open'
*/
open.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: open.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\OpenSetupController::__invoke
* @see Http/Controllers/Setups/OpenSetupController.php:20
* @route '/setups/{run}/open'
*/
const openForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: open.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\OpenSetupController::__invoke
* @see Http/Controllers/Setups/OpenSetupController.php:20
* @route '/setups/{run}/open'
*/
openForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: open.url(args, options),
    method: 'post',
})

open.form = openForm

/**
* @see \App\Http\Controllers\Setups\DismissSetupController::__invoke
* @see Http/Controllers/Setups/DismissSetupController.php:20
* @route '/setups/{run}/dismiss'
*/
export const dismiss = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: dismiss.url(args, options),
    method: 'post',
})

dismiss.definition = {
    methods: ["post"],
    url: '/setups/{run}/dismiss',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\DismissSetupController::__invoke
* @see Http/Controllers/Setups/DismissSetupController.php:20
* @route '/setups/{run}/dismiss'
*/
dismiss.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return dismiss.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\DismissSetupController::__invoke
* @see Http/Controllers/Setups/DismissSetupController.php:20
* @route '/setups/{run}/dismiss'
*/
dismiss.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: dismiss.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\DismissSetupController::__invoke
* @see Http/Controllers/Setups/DismissSetupController.php:20
* @route '/setups/{run}/dismiss'
*/
const dismissForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: dismiss.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\DismissSetupController::__invoke
* @see Http/Controllers/Setups/DismissSetupController.php:20
* @route '/setups/{run}/dismiss'
*/
dismissForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: dismiss.url(args, options),
    method: 'post',
})

dismiss.form = dismissForm

/**
* @see \App\Http\Controllers\Setups\RestartSetupController::__invoke
* @see Http/Controllers/Setups/RestartSetupController.php:20
* @route '/setups/{run}/restart'
*/
export const restart = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: restart.url(args, options),
    method: 'post',
})

restart.definition = {
    methods: ["post"],
    url: '/setups/{run}/restart',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\RestartSetupController::__invoke
* @see Http/Controllers/Setups/RestartSetupController.php:20
* @route '/setups/{run}/restart'
*/
restart.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return restart.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\RestartSetupController::__invoke
* @see Http/Controllers/Setups/RestartSetupController.php:20
* @route '/setups/{run}/restart'
*/
restart.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: restart.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\RestartSetupController::__invoke
* @see Http/Controllers/Setups/RestartSetupController.php:20
* @route '/setups/{run}/restart'
*/
const restartForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: restart.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\RestartSetupController::__invoke
* @see Http/Controllers/Setups/RestartSetupController.php:20
* @route '/setups/{run}/restart'
*/
restartForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: restart.url(args, options),
    method: 'post',
})

restart.form = restartForm

/**
* @see \App\Http\Controllers\Setups\CompleteSetupController::__invoke
* @see Http/Controllers/Setups/CompleteSetupController.php:20
* @route '/setups/{run}/finish'
*/
export const finish = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: finish.url(args, options),
    method: 'post',
})

finish.definition = {
    methods: ["post"],
    url: '/setups/{run}/finish',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\CompleteSetupController::__invoke
* @see Http/Controllers/Setups/CompleteSetupController.php:20
* @route '/setups/{run}/finish'
*/
finish.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return finish.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\CompleteSetupController::__invoke
* @see Http/Controllers/Setups/CompleteSetupController.php:20
* @route '/setups/{run}/finish'
*/
finish.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: finish.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\CompleteSetupController::__invoke
* @see Http/Controllers/Setups/CompleteSetupController.php:20
* @route '/setups/{run}/finish'
*/
const finishForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: finish.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\CompleteSetupController::__invoke
* @see Http/Controllers/Setups/CompleteSetupController.php:20
* @route '/setups/{run}/finish'
*/
finishForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: finish.url(args, options),
    method: 'post',
})

finish.form = finishForm

const setups = {
    show: Object.assign(show, show),
    choose: Object.assign(choose, choose),
    commandLine: Object.assign(commandLine, commandLine),
    folder: Object.assign(folder, folder),
    machineFolder: Object.assign(machineFolder, machineFolder),
    repository: Object.assign(repository, repository),
    open: Object.assign(open, open),
    dismiss: Object.assign(dismiss, dismiss),
    restart: Object.assign(restart, restart),
    finish: Object.assign(finish, finish),
}

export default setups