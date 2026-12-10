<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('games', function(Blueprint $t){ $t->string('final_track')->default('main'); $t->string('final_format')->default('knockout'); $t->string('final_legs')->default('single'); $t->unsignedInteger('final_pair')->nullable(); $t->unsignedBigInteger('final_bye')->nullable(); }); }
 public function down(): void { Schema::table('games',fn(Blueprint $t)=>$t->dropColumn(['final_track','final_format','final_legs','final_pair','final_bye'])); }
};
