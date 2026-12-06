<?php

namespace App\Jobs;

use App\Models\BusinessFile;
use App\Services\ResearchService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;

class ExtractBusinessFile implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $fileId) {}

    public function handle(Parser $parser, ResearchService $research): void
    {
        $file = BusinessFile::with(['business', 'source'])->findOrFail($this->fileId);
        if ($file->mime_type !== 'application/pdf' || ! $file->source) {
            return;
        }
        try {
            $text = mb_substr(trim($parser->parseFile(Storage::disk($file->disk)->path($file->path))->getText()), 0, 50000);
        } catch (\Throwable) {
            $file->source->update([
                'status' => 'unavailable',
                'metadata' => array_merge($file->source->metadata ?? [], ['reason' => 'PDF text could not be extracted.']),
            ]);

            return;
        }

        if ($text === '') {
            $file->source->update([
                'status' => 'unavailable',
                'extracted_text' => '',
                'extracted_at' => now(),
                'metadata' => array_merge($file->source->metadata ?? [], [
                    'extraction_method' => 'pdf-text',
                    'reason' => 'The PDF contains no extractable text; scanned PDFs require OCR.',
                ]),
            ]);

            return;
        }

        $fields = $research->captureCandidates($file->business, $file->source, $text);
        $metadata = array_merge($file->source->metadata ?? [], [
            'extraction_method' => 'pdf-text',
            'extracted_characters' => mb_strlen($text),
            'candidate_fields' => $fields,
            'candidate_count' => $file->business->facts()
                ->where('business_source_id', $file->source->id)
                ->where('status', 'candidate')
                ->count(),
        ]);
        unset($metadata['reason']);
        $file->source->update(['status' => 'extracted', 'extracted_text' => $text, 'extracted_at' => now(), 'metadata' => $metadata]);
    }
}
