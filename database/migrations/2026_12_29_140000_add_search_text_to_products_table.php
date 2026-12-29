<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Nome e marca sem acentos e em minúsculas, usado só na busca.
            $table->text('search_text')->nullable();
        });

        DB::table('products')->select('id', 'name', 'brand')->eachById(function (object $product) {
            DB::table('products')->where('id', $product->id)->update([
                'search_text' => Str::slug("{$product->name} {$product->brand}", ' '),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('search_text');
        });
    }
};
