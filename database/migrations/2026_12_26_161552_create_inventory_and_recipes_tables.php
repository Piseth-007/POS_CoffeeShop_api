<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('unit', 20);
            $table->decimal('current_stock', 12, 3)->default(0.000);
            $table->decimal('low_stock_threshold', 12, 3)->default(0.000);
            $table->decimal('unit_cost', 12, 4)->default(0.0000);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('modifier_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity_required', 12, 3);
            $table->timestampsTz();

            $table->index('ingredient_id', 'idx_recipes_ingredient_id');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->decimal('quantity_change', 12, 3);
            $table->decimal('balance_after', 12, 3);
            $table->string('notes', 255)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['ingredient_id', 'created_at'], 'idx_stock_movements_ingredient_time');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE ingredients ADD CONSTRAINT chk_ingredients_values CHECK (low_stock_threshold >= 0 AND unit_cost >= 0)');
            DB::statement('CREATE INDEX idx_ingredients_low_stock ON ingredients (current_stock, low_stock_threshold) WHERE is_active = TRUE');
            DB::statement('ALTER TABLE recipes ADD CONSTRAINT chk_recipes_quantity CHECK (quantity_required > 0)');
            DB::statement('ALTER TABLE recipes ADD CONSTRAINT chk_recipes_target_xor CHECK ((product_variant_id IS NOT NULL) <> (modifier_id IS NOT NULL))');
            DB::statement('CREATE UNIQUE INDEX uq_recipes_variant_ingredient ON recipes (product_variant_id, ingredient_id) WHERE product_variant_id IS NOT NULL');
            DB::statement('CREATE UNIQUE INDEX uq_recipes_modifier_ingredient ON recipes (modifier_id, ingredient_id) WHERE modifier_id IS NOT NULL');
            DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT chk_stock_movements_change CHECK (quantity_change <> 0)');
            DB::statement('CREATE INDEX idx_stock_movements_order_id ON stock_movements (order_id) WHERE order_id IS NOT NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('recipes');
        Schema::dropIfExists('ingredients');
    }
};
