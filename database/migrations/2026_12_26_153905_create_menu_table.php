<?php

use App\Enums\ModifierSelectionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index(['is_active', 'sort_order'], 'idx_categories_active_sort');
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 160);
            $table->string('sku', 64)->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->decimal('base_price', 12, 2);
            $table->boolean('is_available')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('sku', 64)->nullable()->unique();
            $table->decimal('price', 12, 2);
            $table->decimal('cost_price', 12, 2)->default(0.00);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique(['product_id', 'name'], 'uq_product_variants_name');
            $table->index(['product_id', 'is_active'], 'idx_product_variants_product_active');
        });

        Schema::create('modifier_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('selection_type', 20)->default(ModifierSelectionType::Single->value);
            $table->boolean('is_required')->default(false);
            $table->smallInteger('min_select')->default(0);
            $table->smallInteger('max_select')->nullable();
            $table->timestampsTz();
        });

        Schema::create('modifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modifier_group_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->decimal('price_adjustment', 12, 2)->default(0.00);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_available')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestampsTz();

            $table->unique(['modifier_group_id', 'name'], 'uq_modifiers_group_name');
            $table->index(['modifier_group_id', 'is_available', 'sort_order'], 'idx_modifiers_group_sort');
        });

        Schema::create('product_modifier_group', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('modifier_group_id')->constrained()->cascadeOnDelete();
            $table->integer('sort_order')->default(0);

            $table->primary(['product_id', 'modifier_group_id']);
            $table->index('modifier_group_id', 'idx_pmg_modifier_group_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE products ADD CONSTRAINT chk_products_base_price CHECK (base_price >= 0)');
            DB::statement('CREATE INDEX idx_products_category_available ON products (category_id, is_available, sort_order) WHERE deleted_at IS NULL');
            DB::statement('ALTER TABLE product_variants ADD CONSTRAINT chk_product_variants_price CHECK (price >= 0 AND cost_price >= 0)');
            DB::statement('CREATE UNIQUE INDEX uq_product_variants_one_default ON product_variants (product_id) WHERE is_default = TRUE');
            DB::statement('ALTER TABLE modifier_groups ADD CONSTRAINT chk_modifier_groups_select CHECK (min_select >= 0 AND (max_select IS NULL OR max_select >= min_select))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_modifier_group');
        Schema::dropIfExists('modifiers');
        Schema::dropIfExists('modifier_groups');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
