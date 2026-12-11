param([switch]$StartServer)

$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path -Parent $PSScriptRoot
$envNames = @('DB_HOST','DB_PORT','DB_NAME','DB_USER','DB_PASSWORD')
$previousEnv = @{}
foreach ($name in $envNames) {
    $item = Get-Item -LiteralPath "Env:$name" -ErrorAction SilentlyContinue
    $previousEnv[$name] = if ($item) { $item.Value } else { $null }
}
$dbPassword = Read-Host 'Enter the sprint-5-dev database password' -AsSecureString
$passwordPtr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($dbPassword)

try {
    $env:DB_HOST = 'ep-small-unit-bhy10sz2.c-10.eu-central-1.aws.neon.tech'
    $env:DB_PORT = '5432'
    $env:DB_NAME = 'neondb'
    $env:DB_USER = 'neondb_owner'
    $env:DB_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPtr)

    $probePath = Join-Path $env:TEMP ('campusone-sprint5-probe-' + [guid]::NewGuid().ToString('N') + '.php')
    $probeCode = @'
<?php
require '__DB_CONFIG__';
$pdo = Database::get();
$result = $pdo->query("SELECT current_database() AS database, current_user AS role, current_schema() AS schema, has_schema_privilege(current_user, 'public', 'CREATE') AS can_create")->fetch();
$result['configured_host'] = getenv('DB_HOST');
$result['target_tables'] = [];
foreach (['campus_map_locations', 'emergency_exits'] as $table) {
    $stmt = $pdo->prepare("SELECT column_name, data_type FROM information_schema.columns WHERE table_schema='public' AND table_name=? ORDER BY ordinal_position");
    $stmt->execute([$table]);
    $columns = $stmt->fetchAll();
    $constraints = $pdo->prepare("SELECT conname, pg_get_constraintdef(oid) AS definition FROM pg_constraint WHERE conrelid=to_regclass(?) ORDER BY conname");
    $constraints->execute(['public.' . $table]);
    $indexes = $pdo->prepare("SELECT indexname FROM pg_indexes WHERE schemaname='public' AND tablename=? ORDER BY indexname");
    $indexes->execute([$table]);
    $result['target_tables'][$table] = ['exists' => (bool)$columns, 'columns' => $columns, 'constraints' => $constraints->fetchAll(), 'indexes' => $indexes->fetchAll()];
}
$result['permissions'] = $pdo->query("SELECT has_table_privilege(current_user, 'public.buildings', 'SELECT') AS buildings_select, has_table_privilege(current_user, 'public.buildings', 'INSERT') AS buildings_insert, has_table_privilege(current_user, 'public.buildings', 'UPDATE') AS buildings_update, has_table_privilege(current_user, 'public.buildings', 'DELETE') AS buildings_delete, has_table_privilege(current_user, 'public.buildings', 'REFERENCES') AS buildings_references, has_table_privilege(current_user, 'public.emergency_contacts', 'SELECT') AS contacts_select, has_table_privilege(current_user, 'public.emergency_contacts', 'INSERT') AS contacts_insert, has_table_privilege(current_user, 'public.emergency_contacts', 'UPDATE') AS contacts_update, has_table_privilege(current_user, 'public.emergency_contacts', 'DELETE') AS contacts_delete, has_schema_privilege(current_user, 'public', 'CREATE') AS schema_create")->fetch();
$result['sequences'] = $pdo->query("SELECT c.relname,has_sequence_privilege(current_user,c.oid,'USAGE') AS usage,has_sequence_privilege(current_user,c.oid,'SELECT') AS sel,has_sequence_privilege(current_user,c.oid,'UPDATE') AS upd FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='public' AND c.relkind='S' AND c.relname IN ('buildings_id_seq','emergency_contacts_id_seq') ORDER BY c.relname")->fetchAll();
echo json_encode($result, JSON_UNESCAPED_SLASHES);
'@
    $phpConfigPath = ($repoRoot.Replace('\', '/') + '/config/database.php').Replace("'", "\'")
    $probeCode = $probeCode.Replace('__DB_CONFIG__', $phpConfigPath)
    [System.IO.File]::WriteAllText($probePath, $probeCode, [System.Text.UTF8Encoding]::new($false))

    $probeOutput = & php $probePath
    if ($LASTEXITCODE -ne 0) { throw 'PHP connection probe failed.' }
    try { $probe = $probeOutput | ConvertFrom-Json } catch { throw 'Connection was not verified. Check the entered password and PHP configuration.' }
    if (-not $probe.database) { throw 'Connection was not verified. Check the entered password and PHP configuration.' }
    if ($probe.configured_host -ne 'ep-small-unit-bhy10sz2.c-10.eu-central-1.aws.neon.tech' -or $probe.database -ne 'neondb' -or $probe.role -ne 'neondb_owner') {
        throw 'Connected database identity does not match the confirmed sprint-5-dev target.'
    }

    Write-Output "Connected host: $($probe.configured_host)"
    Write-Output "Database: $($probe.database); role: $($probe.role); schema: $($probe.schema)"
    Write-Output "Schema CREATE privilege: $($probe.can_create)"
    foreach ($table in @('campus_map_locations', 'emergency_exits')) {
        $item = $probe.target_tables.$table
        if (-not $item.exists) { Write-Output "${table}: absent"; continue }
        Write-Output "${table}: exists; columns=$($item.columns.Count); constraints=$($item.constraints.Count); indexes=$($item.indexes.Count)"
        foreach ($column in $item.columns) { Write-Output "  $($column.column_name): $($column.data_type)" }
        foreach ($constraint in $item.constraints) { Write-Output "  constraint $($constraint.conname): $($constraint.definition)" }
        foreach ($index in $item.indexes) { Write-Output "  index $($index.indexname)" }
    }
    Write-Output "Existing buildings privileges: SELECT=$($probe.permissions.buildings_select), INSERT=$($probe.permissions.buildings_insert), UPDATE=$($probe.permissions.buildings_update), DELETE=$($probe.permissions.buildings_delete), REFERENCES=$($probe.permissions.buildings_references)"
    Write-Output "Existing emergency_contacts privileges: SELECT=$($probe.permissions.contacts_select), INSERT=$($probe.permissions.contacts_insert), UPDATE=$($probe.permissions.contacts_update), DELETE=$($probe.permissions.contacts_delete); schema CREATE=$($probe.permissions.schema_create)"
    foreach ($sequence in $probe.sequences) { Write-Output "Sequence $($sequence.relname): USAGE=$($sequence.usage), SELECT=$($sequence.sel), UPDATE=$($sequence.upd)" }

    if ($StartServer) {
        Write-Output 'Starting the local PHP server on http://127.0.0.1:8000 using sprint-5-dev credentials. Press Ctrl+C to stop.'
        & php -S 127.0.0.1:8000 -t $repoRoot
    }
} finally {
    if ($probePath -and (Test-Path -LiteralPath $probePath)) { Remove-Item -LiteralPath $probePath -Force }
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPtr)
    foreach ($name in $envNames) {
        if ($null -eq $previousEnv[$name]) { Remove-Item -LiteralPath "Env:$name" -ErrorAction SilentlyContinue }
        else { Set-Item -LiteralPath "Env:$name" -Value $previousEnv[$name] }
    }
}
