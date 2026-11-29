<?php
require __DIR__.'/../laravel/vendor/autoload.php';
$app = require __DIR__.'/../laravel/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$documents = Illuminate\Support\Facades\DB::table('knowledge_documents')->whereIn('filename', ['tri-thuc-cmc.md', 'sai-gon-cmc-nghiep-vu.md', 'sai-gon-cmc-san-pham.md'])->get();
echo 'READY='.$documents->where('status', 'ready')->where('active', true)->count().';ERROR='.$documents->where('status', 'error')->count().PHP_EOL;
