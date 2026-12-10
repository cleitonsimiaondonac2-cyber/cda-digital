<?php
namespace App\Jobs;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
class IndexDocumentJob implements ShouldQueue { use Queueable; public function __construct(public $documentId){} public function handle(): void {} }
