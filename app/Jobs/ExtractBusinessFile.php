<?php

namespace App\Jobs;

use App\Models\BusinessFile;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;

class ExtractBusinessFile implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $fileId) {}

    public function handle(Parser $parser): void
    {
        $file = BusinessFile::with('source')->findOrFail($this->fileId);
        if ($file->mime_type !== 'application/pdf' || ! $file->source) {
            return;
        }
        try {
            $text = $parser->parseFile(Storage::disk($file->disk)->path($file->path))->getText();
            $file->source->update(['status' => 'extracted', 'extracted_text' => mb_substr(trim($text), 0, 50000), 'extracted_at' => now()]);
        } catch (\Throwable $e) {
            $file->source->update(['status' => 'unavailable', 'metadata' => ['reason' => 'PDF text could not be extracted.']]);
        }
    }
}
