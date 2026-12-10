<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('tournaments',function(Blueprint $t){$t->json('final_settings')->nullable();$t->json('final_byes')->nullable();});}
 public function down():void {Schema::table('tournaments',fn(Blueprint $t)=>$t->dropColumn(['final_settings','final_byes']));}
};
