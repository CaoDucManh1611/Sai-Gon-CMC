<?php

namespace App\Console\Commands;

use App\Jobs\IndexKnowledgeDocument;
use App\Services\MarkdownChunker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportKnowledge extends Command
{
    protected $signature = 'rag:import-legacy {--index : Approve and queue indexing of existing knowledge}';

    protected $description = 'Import bundled knowledge documents without duplicating existing documents';

    public function handle(MarkdownChunker $chunker): int
    {
        $legacy = json_decode(file_get_contents(resource_path('ai/chatbot_knowledge.vi.json')), true, 512, JSON_THROW_ON_ERROR);
        $documents = [
            [
                'title' => 'Hướng dẫn khách hàng Sài Gòn CMC',
                'filename' => 'tri-thuc-cmc.md',
                'markdown' => "# Kho tri thức khách hàng\n\n".collect($legacy['chunks'])
                    ->map(fn ($chunk) => '## '.$chunk['title']."\n\n".$chunk['content'])->implode("\n\n"),
            ],
            [
                'title' => 'Nghiệp vụ',
                'filename' => 'sai-gon-cmc-nghiep-vu.md',
                'markdown' => file_get_contents(resource_path('ai/bundled/sai-gon-cmc-nghiep-vu.md')),
            ],
            [
                'title' => 'Sản phẩm',
                'filename' => 'sai-gon-cmc-san-pham.md',
                'markdown' => file_get_contents(resource_path('ai/bundled/sai-gon-cmc-san-pham.md')),
            ],
        ];
        $imported = 0;

        foreach ($documents as $document) {
            if (DB::table('knowledge_documents')->where('filename', $document['filename'])->exists()) {
                continue;
            }

            $id = (string) Str::uuid();
            $version = (string) Str::uuid();
            DB::table('knowledge_documents')->insert([
                'id' => $id,
                'title' => $document['title'],
                'filename' => $document['filename'],
                'markdown' => $document['markdown'],
                'chunks' => json_encode($chunker->split($document['markdown']), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'status' => $this->option('index') ? 'queued' : 'draft',
                'active' => true,
                'index_version' => $version,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            if ($this->option('index')) {
                IndexKnowledgeDocument::dispatch($id, $version);
            }
            $imported++;
        }

        if ($imported === 0) {
            $this->info('Các tài liệu tri thức đóng gói đã có trong cơ sở dữ liệu.');

            return self::SUCCESS;
        }

        $this->info("Đã nhập {$imported} tài liệu tri thức đóng gói.");

        return self::SUCCESS;
    }
}
