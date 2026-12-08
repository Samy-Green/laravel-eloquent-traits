<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tables partagées par les tests des nouveaux traits.
 */
function createSharedTables(): void
{
    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
    });

    Schema::create('authors', function (Blueprint $table) {
        $table->id();
        $table->string('name');
    });

    Schema::create('posts', function (Blueprint $table) {
        $table->id();
        $table->foreignId('author_id')->nullable();
        $table->string('title')->nullable();
        $table->text('body')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamp('published_at')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->foreignId('created_by')->nullable();
        $table->foreignId('updated_by')->nullable();
        $table->foreignId('deleted_by')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('comments', function (Blueprint $table) {
        $table->id();
        $table->foreignId('post_id');
        $table->string('body')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('replies', function (Blueprint $table) {
        $table->id();
        $table->foreignId('comment_id');
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('post_logs', function (Blueprint $table) {
        $table->id();
        $table->foreignId('post_id');
        $table->timestamps();
    });

    Schema::create('items', function (Blueprint $table) {
        $table->id();
        $table->unsignedInteger('list_id')->nullable();
        $table->string('name')->nullable();
        $table->unsignedInteger('position')->nullable();
        $table->boolean('is_default')->default(false);
    });

    Schema::create('invoices', function (Blueprint $table) {
        $table->id();
        $table->unsignedInteger('company_id')->nullable();
        $table->string('reference')->nullable();
        $table->string('token')->nullable()->unique();
        $table->string('code')->nullable();
        $table->integer('amount')->nullable();
        $table->string('email')->nullable();
        $table->string('customer')->nullable();
        $table->string('phone')->nullable();
        $table->string('notes')->nullable();
        $table->string('secret')->nullable();
        $table->string('status')->nullable();
        $table->unsignedInteger('lock_version')->nullable();
        $table->timestamps();
    });
}
