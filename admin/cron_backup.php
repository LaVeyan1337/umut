<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }
require_once __DIR__ . '/backup_lib.php';
try { $r=create_site_backup(); $deleted=prune_backups(14); fwrite(STDOUT,"Backup: {$r['name']} | DB {$r['manifest']['tables']} tables / {$r['manifest']['rows']} rows | uploads {$r['manifest']['uploads_files']} files | pruned {$deleted}\n"); }
catch(Throwable $e){ fwrite(STDERR,'Backup failed: '.$e->getMessage()."\n"); exit(1); }
