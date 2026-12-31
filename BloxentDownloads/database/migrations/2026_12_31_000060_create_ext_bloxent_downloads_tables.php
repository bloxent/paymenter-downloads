<?php

use App\Models\NotificationTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The words first: a shop with other columns stops here, before a table is made.
        $button = "\n\n<div class=\"action\">\n<a class=\"button button-blue\" href=\"{{ route('bxdownloads.mine') }}\">\nOpen your downloads\n</a>\n</div>";
        foreach ([
            'bxdownloads_ready' => ['It is ready for you', '**{{ $what }}** is in your account now.', '{{ $what }} is in your account now.', 'Tell me when a file or a key is ready for me'],
            'bxdownloads_new' => ['New version of {{ $what }}', "There is a new version of **{{ \$what }}**: {{ \$version }}\n\n{{ \$notes }}", '{{ $version }} is there.', 'Tell me about new versions of my files'],
        ] as $key => [$subject, $body, $short, $ask]) {
            NotificationTemplate::firstOrNew(['key' => $key])->forceFill(['subject' => $subject, 'body' => "# $subject\n\n$body$button", 'enabled' => true, 'mail_enabled' => 'choice_on', 'in_app_enabled' => 'choice_on', 'in_app_title' => $subject, 'in_app_body' => $short, 'in_app_url' => '{{ route("bxdownloads.mine") }}', 'edit_preference_message' => $ask])->save();
        }
        Schema::create('ext_bloxent_downloads_files', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->text('about')->nullable();
            $table->json('products')->nullable();
            $table->unsignedInteger('updates_days')->nullable();
            $table->boolean('keeps')->default(true);
            $table->boolean('is_on')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
        Schema::create('ext_bloxent_downloads_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('file_id')->constrained('ext_bloxent_downloads_files')->cascadeOnDelete();
            $table->string('name', 40);
            $table->text('notes')->nullable();
            $table->string('path', 500);
            $table->string('called', 200);
            $table->unsignedBigInteger('size')->default(0);
            $table->string('sha256', 64)->nullable();
            $table->unsignedInteger('loads')->default(0);
            $table->dateTime('told_at')->nullable();
            $table->timestamps();
        });
        Schema::create('ext_bloxent_downloads_sets', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('kind', 10)->default('stock');
            $table->text('about')->nullable();
            $table->json('products')->nullable();
            $table->unsignedInteger('seats')->nullable();
            $table->boolean('adds_stock')->default(false);
            $table->unsignedInteger('low')->default(5);
            $table->timestamps();
        });
        Schema::create('ext_bloxent_downloads_keys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('set_id')->constrained('ext_bloxent_downloads_sets')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('code');
            $table->string('hash', 64)->unique();
            $table->string('state', 10)->default('free');
            $table->dateTime('given_at')->nullable();
            $table->dateTime('seen_at')->nullable();
            $table->timestamps();
            $table->index(['set_id', 'state']);
        });
        Schema::create('ext_bloxent_downloads_machines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('key_id')->constrained('ext_bloxent_downloads_keys')->cascadeOnDelete();
            $table->string('machine', 64);
            $table->string('name', 60)->nullable();
            $table->dateTime('last_at');
            $table->timestamps();
            $table->unique(['key_id', 'machine']);
        });
        Schema::create('ext_bloxent_downloads_loads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('version_id')->constrained('ext_bloxent_downloads_versions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('at');
        });
        Schema::create('ext_bloxent_downloads_signing', function (Blueprint $table): void {
            $table->id();
            $table->string('public', 100);
            $table->text('secret');
        });
    }

    public function down(): void
    {
        foreach (['signing', 'loads', 'machines', 'keys', 'sets', 'versions', 'files'] as $one) {
            Schema::dropIfExists("ext_bloxent_downloads_$one");
        }
        NotificationTemplate::whereIn('key', ['bxdownloads_ready', 'bxdownloads_new'])->delete();
    }
};
