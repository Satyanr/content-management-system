<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_assets', function (Blueprint $table): void {
            $table->char('sha256', 64)->nullable();
            $table->char('checksum_stat', 64)->nullable();
            $table->timestamp('checksum_verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('media_assets', fn (Blueprint $table) => $table->dropColumn([
            'sha256', 'checksum_stat', 'checksum_verified_at',
        ]));
    }
};
