<?php

namespace App\Console\Commands;

use App\Models\Member;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportLegacyMembers extends Command
{
    protected $signature = 'import:legacy-members';
    protected $description = 'Import legacy members from JSON file';

    public function handle(): int
    {
        $jsonPath = '/home/cleiton/Projetos/cda-digital/site/data/membros.json';
        
        if (!file_exists($jsonPath)) {
            $this->error("File not found: {$jsonPath}");
            return 1;
        }

        $data = json_decode(file_get_contents($jsonPath), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->error('Invalid JSON: ' . json_last_error_msg());
            return 1;
        }

        $this->info("Processing " . count($data) . " members...");

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $licenseNumbers = [];
        $duplicateLicense = null;

        DB::transaction(function () use ($data, &$imported, &$updated, &$skipped, &$licenseNumbers, &$duplicateLicense) {
            foreach ($data as $item) {
                $legacyRef = $item['nCarta'] ?? null;
                
                if (!$legacyRef) {
                    $skipped++;
                    continue;
                }

                // Track license numbers for duplicate detection
                if (isset($licenseNumbers[$legacyRef])) {
                    $duplicateLicense = $legacyRef;
                }
                $licenseNumbers[$legacyRef] = ($licenseNumbers[$legacyRef] ?? 0) + 1;

                // Use composite key for idempotency: legacy_ref + full_name
                $fullName = $item['nome'] ?? '';
                $compositeKey = $legacyRef . '|' . $fullName;

                $existing = Member::where('legacy_ref', $legacyRef)
                    ->where('full_name', $fullName)
                    ->first();

                $memberData = [
                    'license_number' => $legacyRef,
                    'full_name' => $fullName,
                    'status' => ($item['activo'] ?? false) ? 'active' : 'inactive',
                    'data_quality_flag' => $legacyRef === '011801160313' ? 'duplicate_license' : null,
                    'legacy_ref' => $legacyRef,
                    'source_ref' => 'membros.json',
                ];

                if ($existing) {
                    $existing->update($memberData);
                    $updated++;
                } else {
                    // Generate member_number automatically
                    $memberData['member_number'] = $this->generateMemberNumber();
                    Member::create($memberData);
                    $imported++;
                }
            }
        });

        $this->info("Imported: {$imported}");
        $this->info("Updated: {$updated}");
        $this->info("Skipped: {$skipped}");
        
        $totalMembers = Member::count();
        $uniqueLicenses = Member::whereNotNull('license_number')->distinct('license_number')->count();
        
        $this->info("Total members in DB: {$totalMembers}");
        $this->info("Unique license_numbers: {$uniqueLicenses}");
        
        if ($duplicateLicense) {
            $this->warn("Duplicate license_number detected: {$duplicateLicense}");
        }

        return 0;
    }

    private function generateMemberNumber(): string
    {
        $prefix = 'CDA';
        $year = now()->format('Y');
        
        // Find the highest sequence for this year
        $lastMember = Member::where('member_number', 'like', "{$prefix}-{$year}-%")
            ->orderBy('member_number', 'desc')
            ->first();
        
        if ($lastMember) {
            $lastSeq = (int) substr($lastMember->member_number, -4);
            $seq = $lastSeq + 1;
        } else {
            $seq = 1;
        }
        
        return "{$prefix}-{$year}-" . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}