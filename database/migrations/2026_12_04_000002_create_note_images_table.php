<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('note_images', function(Blueprint $t){$t->id();$t->foreignUuid('note_id')->constrained('notes')->cascadeOnDelete();$t->string('name');$t->string('path');$t->string('mime',64);$t->timestamps();}); }
 public function down(): void { Schema::dropIfExists('note_images'); }
};
