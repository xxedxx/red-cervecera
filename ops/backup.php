<?php
// CLI-only database export. No credentials or database content leave the hosting account.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
chdir('/home/redcervecera');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$c = config('database.connections.' . config('database.default'));
$path = $argv[1] ?? null;
if (!$path || strpos(realpath(dirname($path)), '/home/redcervecera/public_html/old') !== 0) { fwrite(STDERR, "Invalid backup destination\n"); exit(1); }
$tmp = tempnam('/home/redcervecera/tmp', 'mysql-backup-');
chmod($tmp, 0600);
$options = "[client]\n";
foreach (['host'=>'host','port'=>'port','username'=>'user','password'=>'password'] as $key=>$option) {
    if (isset($c[$key])) $options .= $option . '=' . '"' . addcslashes((string)$c[$key], "\\\"\n\r") . '"' . "\n";
}
file_put_contents($tmp, $options);
try {
    $cmd = ['/bin/mysqldump', '--defaults-extra-file='.$tmp, '--single-transaction', '--no-tablespaces', '--skip-lock-tables', '--hex-blob', $c['database']];
    $process = proc_open($cmd, [0=>['pipe','r'],1=>['file',$path,'w'],2=>['file',$path.'.log','w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Cannot start database export');
    fclose($pipes[0]);
    $code = proc_close($process);
    if ($code !== 0 || !is_file($path) || filesize($path) === 0) throw new RuntimeException('Database export failed; inspect protected log');
    chmod($path, 0600);
    echo "Database export completed (".filesize($path)." bytes)\n";
} finally { unlink($tmp); }
