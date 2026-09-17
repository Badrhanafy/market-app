<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {

            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('category_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('name');

            $table->text('description');

            $table->decimal('price', 10, 2);

            $table->string('condition');

            $table->string('city');

            $table->enum('status', [
                'available',
                'reserved',
                'sold'
            ])->default('available');

            $table->unsignedInteger('views_count')->default(0);

            $table->unsignedInteger('likes_count')->default(0);

            $table->decimal('rating_avg', 2, 1)->default(0);
            
          

            $table->unsignedInteger('rating_count')->default(0);

            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};