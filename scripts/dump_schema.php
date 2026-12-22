<?php
// Usage: php dump_schema.php /path/to/laravel  > schema.sql
$base = $argv[1];
require $base.'/vendor/autoload.php';
$app = require $base.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
// Admin accounts from the local database (bcrypt hashes only), so the same login works on the server.
$local = $app['db']->connection();
$admins = $local->table('users')->orderBy('id')->get(['name', 'email', 'password']);
$quoted = $admins->map(fn ($a) => array_map(fn ($v) => $local->getPdo()->quote((string) $v), [$a->name, $a->email, $a->password]));
// A separate, never-connected MySQL connection that only records the SQL (the local app may itself run on MySQL).
config(['database.connections.schema_dump' => array_merge(config('database.connections.mysql'), ['host' => '127.0.0.1', 'port' => 1]), 'database.default' => 'schema_dump']);
$app->forgetInstance('db.schema');
Illuminate\Support\Facades\Schema::clearResolvedInstances();
Illuminate\Support\Facades\DB::clearResolvedInstances();
$db = $app['db']->connection('schema_dump');
$db->setPdo(fn () => throw new RuntimeException('no connect'));
$files = glob($base.'/database/migrations/*.php'); sort($files);
$out = ["-- Paint a Wish: MySQL schema for phpMyAdmin (generated from the Laravel migrations)", "SET NAMES utf8mb4;", ""];
$names = [];
$out[] = "create table `migrations` (`id` int unsigned not null auto_increment primary key, `migration` varchar(255) not null, `batch` int not null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';";
foreach ($files as $f) {
    $m = require $f;
    $queries = $db->pretend(fn () => $m->up());
    foreach ($queries as $q) $out[] = rtrim($q['query'], ';').';';
    $names[] = basename($f, '.php');
}
$out[] = '';
foreach ($names as $n) $out[] = "insert into `migrations` (`migration`, `batch`) values ('$n', 1);";
$out[] = '';
$out[] = '-- Admin accounts (passwords are bcrypt hashes)';
foreach ($quoted as [$name, $email, $password]) {
    $out[] = 'insert into `users` (`name`, `email`, `password`, `created_at`, `updated_at`) values ('.$name.', '.$email.', '.$password.', now(), now());';
}
if (count($admins) === 0) fwrite(STDERR, "WARNING: no admin in the local database. Run: php artisan admin:create you@example.com \"Name\" --generate\n");
echo implode("\n", $out)."\n";
