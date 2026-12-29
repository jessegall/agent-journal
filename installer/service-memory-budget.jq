# Memory headroom for service trials and for the workers that handle waiting hooks.
def idle_percent: 80;
def peak_percent: 95;

# An amount of memory as the chart writes it, in mebibytes.
def mebibytes: if endswith("Gi") then (rtrimstr("Gi") | tonumber) * 1024 else rtrimstr("Mi") | tonumber end;

def php_worker_limit($workers; $headroomMiB; $minimumMiB):
    ($workers * 150 + $headroomMiB) as $idleMiB
    | ([($idleMiB * 100 / idle_percent / 256 | ceil) * 256, $minimumMiB] | max);

def hook_budget($cores):
    ([[$cores * 3 / 4 | floor, 2] | max, 16] | min) as $workers
    | {workers: $workers, limitMiB: php_worker_limit($workers; 256; 2048)};

def php_service_budgets($workerTierMiB; $credentialsTierMiB):
    {worker: php_worker_limit(1; 256; $workerTierMiB),
     credentials: php_worker_limit(1; 128; $credentialsTierMiB),
     scheduler: php_worker_limit(2; 128; $workerTierMiB),
     long: php_worker_limit(1; 512; 1024)};
