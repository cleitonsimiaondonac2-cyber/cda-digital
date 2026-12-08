<?php

namespace App\Console\Commands;

use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\DocumentFile;
use App\Models\DocumentVersion;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Signature('app:import-legacy-documents')]
#[Description('Import legacy documents from JSON and PDF files')]
class ImportLegacyDocuments extends Command
{
    protected string $jsonPath = '/home/cleiton/Projetos/cda-digital/site/data/documentos.json';
    protected string $curatedPath = '/home/cleiton/Projetos/cda-digital/site/js/dados.js';
    protected string $pdfSourceDir = '/tmp/opencode/cda-fork-reference/legado/docs/docs';
    protected string $storageDisk = 'local';

    public function handle(): int
    {
        $this->info('Starting legacy documents import...');

        // 1. Load source data
        $documentsData = $this->loadDocumentsJson();
        $curatedData = $this->loadCuratedData();

        // 2. Build lookup for curated items by filename
        $curatedByFile = [];
        foreach ($curatedData as $item) {
            $curatedByFile[$item['ficheiro']] = $item;
        }

        // 3. Get unique categories from tipo
        $categories = $this->getUniqueCategories($documentsData);
        $this->info("Found {$categories->count()} unique categories");

        // 4. Create categories
        $categoryMap = $this->createCategories($categories);

        // 5. Process each document
        $stats = [
            'documents' => 0,
            'files' => 0,
            'unique_files' => 0,
            'featured' => 0,
            'skipped' => 0,
        ];

        $checksumMap = []; // checksum -> DocumentFile
        $processedChecksums = [];

        foreach ($documentsData as $docData) {
            $filename = $docData['ficheiro'];
            $pdfPath = "{$this->pdfSourceDir}/{$filename}";

            if (!File::exists($pdfPath)) {
                $this->warn("PDF not found: {$filename}");
                $stats['skipped']++;
                continue;
            }

            // Compute SHA-256
            $checksum = hash_file('sha256', $pdfPath);
            $fileSize = File::size($pdfPath);

            // Get or create category
            $tipo = $docData['tipo'] ?? 'Outro';
            $category = $categoryMap[$tipo] ?? $categoryMap['Outro'];

            // Check if curated
            $isCurated = isset($curatedByFile[$filename]);
            $curatedItem = $curatedByFile[$filename] ?? null;

            // Create Document
            $title = $docData['titulo'] ?? $filename;
            $baseSlug = Str::slug($title);
            $slug = $baseSlug;
            $suffix = 1;
            while (Document::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$suffix}";
                $suffix++;
            }

            $document = Document::firstOrCreate(
                ['source_ref' => $filename],
                [
                    'category_id' => $category->id,
                    'title' => $title,
                    'slug' => $slug,
                    'reference' => $docData['numero'],
                    'year' => $docData['ano'],
                    'issuer' => $docData['emissor'],
                    'summary' => null,
                    'status' => 'published',
                    'featured' => $isCurated,
                    'curated_at' => $isCurated ? now() : null,
                    'curated_by' => $isCurated ? 1 : null, // Assuming user ID 1 exists
                    'legacy_ref' => $isCurated ? $filename : null,
                ]
            );

            // Create DocumentVersion
            $version = DocumentVersion::firstOrCreate(
                ['document_id' => $document->id, 'version_no' => 1],
                [
                    'status' => 'approved',
                    'notes' => 'Imported from legacy',
                ]
            );

            // Storage key and path (deduplicate storage by checksum)
            $storageKey = "{$checksum}/{$filename}";
            $destPath = "documents/{$storageKey}";

            // Copy to storage if not already there
            if (!Storage::disk($this->storageDisk)->exists($destPath)) {
                Storage::disk($this->storageDisk)->put($destPath, File::get($pdfPath));
            }

            // Check if a DocumentFile with this checksum already exists
            $existingFile = DocumentFile::where('checksum_sha256', $checksum)->first();

            if ($existingFile) {
                // Reuse existing file - just link it to this version
                // Note: document_version_id is set on creation, we need to handle this differently
                // For now, we'll create a new DocumentFile with same checksum but different storage_key if needed
                // But the unique constraint on checksum_sha256 prevents this.
                // The correct approach: we should not create duplicate DocumentFile entries
                // Instead, we could add a pivot table or allow multiple versions to reference the same file.
                // For this import, we'll skip creating a new DocumentFile if checksum exists
                $stats['files']++;
                if (!isset($processedChecksums[$checksum])) {
                    $processedChecksums[$checksum] = true;
                    $stats['unique_files']++;
                }
            } else {
                $documentFile = DocumentFile::create([
                    'document_version_id' => $version->id,
                    'storage_key' => $storageKey,
                    'checksum_sha256' => $checksum,
                    'mime_type' => 'application/pdf',
                    'size_bytes' => $fileSize,
                    'original_filename' => $filename,
                    'page_count' => null,
                ]);

                $stats['files']++;
                if (!isset($processedChecksums[$checksum])) {
                    $processedChecksums[$checksum] = true;
                    $stats['unique_files']++;
                }
            }

            $stats['documents']++;
            if ($isCurated) {
                $stats['featured']++;
            }
        }

        $this->info('Import completed!');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Documents', $stats['documents']],
                ['Document Files (total)', $stats['files']],
                ['Unique Files (by checksum)', $stats['unique_files']],
                ['Featured', $stats['featured']],
                ['Skipped (missing PDF)', $stats['skipped']],
            ]
        );

        return Command::SUCCESS;
    }

    protected function loadDocumentsJson(): array
    {
        $content = File::get($this->jsonPath);
        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->error('Failed to parse documentos.json: ' . json_last_error_msg());
            return [];
        }

        return $data;
    }

    protected function loadCuratedData(): array
    {
        $content = File::get($this->curatedPath);

        // Extract the DOCUMENTOS array from the JavaScript file
        if (preg_match('/"DOCUMENTOS"\s*:\s*(\[.*?\])/s', $content, $matches)) {
            $json = $matches[1];
            $data = json_decode($json, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->error('Failed to parse curated data: ' . json_last_error_msg());
                return [];
            }

            return $data;
        }

        $this->error('Could not find DOCUMENTOS array in dados.js');
        return [];
    }

    protected function getUniqueCategories(array $documentsData): \Illuminate\Support\Collection
    {
        $categories = collect($documentsData)
            ->pluck('tipo')
            ->filter()
            ->unique()
            ->values();

        return $categories;
    }

    protected function createCategories(\Illuminate\Support\Collection $categories): array
    {
        $map = [];

        foreach ($categories as $index => $name) {
            $slug = Str::slug($name);

            $category = DocumentCategory::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'description' => null,
                    'sort_order' => $index,
                ]
            );

            $map[$name] = $category;
        }

        return $map;
    }
}
