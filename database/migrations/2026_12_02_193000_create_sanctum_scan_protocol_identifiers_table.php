<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sanctum_scan_protocol_identifiers', function (Blueprint $table) {
            $table->id();
            $table->string('protocol_id', 74)->unique('sanctum_scan_protocol_id_unique');
            $table->string('object_type', 20)->index('sanctum_scan_protocol_object_type_index');
            $table->string('subject_type', 48);
            $table->unsignedBigInteger('subject_id');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('retired_at')->nullable();

            $table->unique(
                ['subject_type', 'subject_id'],
                'sanctum_scan_protocol_subject_unique'
            );
        });
    }

    public function down(): void
    {
        // Protocol identifiers are durable external references. Never drop the
        // registry if it contains mappings: doing so would destroy the only
        // persistent link between public protocol IDs and internal subjects.
        // This guard runs before any DDL so a refusal leaves the table intact.
        if (Schema::hasTable('sanctum_scan_protocol_identifiers')
            && DB::table('sanctum_scan_protocol_identifiers')->exists()) {
            throw new LogicException(
                'Cannot roll back the protocol identifier registry while mappings exist. '
                . 'Export and reconcile every mapping through an approved recovery plan first.'
            );
        }

        Schema::dropIfExists('sanctum_scan_protocol_identifiers');
    }
};
