<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ext_bloxent_downloads_files', function (Blueprint $table): void {
            $table->boolean('marks')->default(false);
            $table->text('mark_text')->nullable();
        });
        Schema::create('ext_bloxent_downloads_marks', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 24)->unique();
            $table->foreignId('version_id')->nullable()->constrained('ext_bloxent_downloads_versions')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            // Still to be read when the version is gone.
            $table->string('what', 160);
            $table->timestamps();
            $table->unique(['version_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ext_bloxent_downloads_marks');
        Schema::table('ext_bloxent_downloads_files', fn (Blueprint $table) => $table->dropColumn(['marks', 'mark_text']));
    }
};
