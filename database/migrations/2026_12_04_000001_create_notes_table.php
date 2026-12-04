<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('notes', function(Blueprint $t){$t->uuid('id')->primary();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('title',200)->default('');$t->longText('content');$t->unsignedBigInteger('version')->default(1);$t->timestamp('pinned_at')->nullable();$t->timestamps();$t->index(['user_id','updated_at']);}); }
 public function down(): void { Schema::dropIfExists('notes'); }
};
