<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('oms_product_id')->nullable()->unique();
            $table->string('oms_main_media_id')->nullable()->index();
            $table->string('oms_main_media_checksum')->nullable();
            $table->string('oms_video_media_id')->nullable()->index();
            $table->string('oms_video_media_checksum')->nullable();
            $table->text('main_image_url')->nullable();
        });
        Schema::table('product_images', function (Blueprint $table) {
            $table->string('oms_media_id')->nullable()->index();
            $table->string('oms_media_checksum')->nullable();
            $table->text('source_url')->nullable();
        });
        Schema::create('oms_catalog_logs', function (Blueprint $table) {
            $table->id();
            $table->string('action', 80);
            $table->string('sku')->nullable();
            $table->unsignedSmallInteger('http_status');
            $table->boolean('success');
            $table->text('message')->nullable();
            $table->timestamps();
            $table->index(['success', 'created_at']);
        });
        if (! Schema::hasTable('jobs')) {
            Schema::create('jobs', function (Blueprint $table) {
                $table->id();
                $table->string('queue')->index();
                $table->longText('payload');
                $table->unsignedTinyInteger('attempts');
                $table->unsignedInteger('reserved_at')->nullable();
                $table->unsignedInteger('available_at');
                $table->unsignedInteger('created_at');
            });
        }
        if (! Schema::hasTable('failed_jobs')) {
            Schema::create('failed_jobs', function (Blueprint $table) {
                $table->id();
                $table->string('uuid')->unique();
                $table->text('connection');
                $table->text('queue');
                $table->longText('payload');
                $table->longText('exception');
                $table->timestamp('failed_at')->useCurrent();
            });
        }
    }
    public function down(): void
    {
        Schema::dropIfExists('oms_catalog_logs');
        Schema::table('product_images', fn (Blueprint $table) => $table->dropColumn(['oms_media_id','oms_media_checksum','source_url']));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['oms_product_id','oms_main_media_id','oms_main_media_checksum','oms_video_media_id','oms_video_media_checksum','main_image_url']));
    }
};
