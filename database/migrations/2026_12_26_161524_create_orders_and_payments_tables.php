<?php

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTxStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('phone', 30)->nullable()->unique();
            $table->string('email', 255)->nullable()->unique();
            $table->integer('points_balance')->default(0);
            $table->decimal('total_spent', 12, 2)->default(0.00);
            $table->timestampsTz();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->integer('queue_number');
            $table->foreignId('shift_id')->constrained()->restrictOnDelete();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('order_type', 20)->default(OrderType::Takeaway->value);
            $table->string('table_number', 20)->nullable();
            $table->string('status', 20)->default(OrderStatus::Pending->value);
            $table->string('payment_status', 20)->default(PaymentStatus::Unpaid->value);
            $table->decimal('subtotal', 12, 2)->default(0.00);
            $table->string('discount_type', 20)->nullable();
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();

            $table->index(['shift_id', 'status'], 'idx_orders_shift_status');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name', 160);
            $table->string('variant_name', 100);
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('modifiers_total', 12, 2)->default(0.00);
            $table->decimal('line_total', 12, 2);
            $table->string('notes', 255)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index('order_id', 'idx_order_items_order_id');
            $table->index('product_id', 'idx_order_items_product_id');
        });

        Schema::create('order_item_modifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('modifier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('modifier_group_name', 120);
            $table->string('modifier_name', 120);
            $table->decimal('price_adjustment', 12, 2)->default(0.00);

            $table->index('order_item_id', 'idx_order_item_modifiers_item_id');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('shift_id')->constrained()->restrictOnDelete();
            $table->string('method', 20);
            $table->decimal('amount', 12, 2);
            $table->decimal('tendered_amount', 12, 2)->nullable();
            $table->decimal('change_amount', 12, 2)->default(0.00);
            $table->string('reference_number', 100)->nullable();
            $table->string('status', 20)->default(PaymentTxStatus::Completed->value);
            $table->timestampTz('paid_at')->useCurrent();
            $table->timestampsTz();

            $table->index('order_id', 'idx_payments_order_id');
            $table->index(['shift_id', 'method', 'status'], 'idx_payments_shift_method');
            $table->index('paid_at', 'idx_payments_paid_at');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE customers ADD CONSTRAINT chk_customers_balances CHECK (points_balance >= 0 AND total_spent >= 0)');
            DB::statement('ALTER TABLE orders ADD CONSTRAINT chk_orders_totals CHECK (queue_number > 0 AND subtotal >= 0 AND discount_amount >= 0 AND tax_amount >= 0 AND total_amount >= 0)');
            DB::statement("CREATE INDEX idx_orders_kds_queue ON orders (status, created_at ASC) WHERE status IN ('pending', 'preparing', 'ready')");
            DB::statement('CREATE INDEX idx_orders_paid_at ON orders (paid_at DESC) WHERE paid_at IS NOT NULL');
            DB::statement('CREATE INDEX idx_orders_customer_id ON orders (customer_id) WHERE customer_id IS NOT NULL');
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_values CHECK (quantity > 0 AND unit_price >= 0 AND line_total >= 0)');
            DB::statement('ALTER TABLE payments ADD CONSTRAINT chk_payments_amounts CHECK (amount > 0 AND (tendered_amount IS NULL OR tendered_amount >= amount) AND change_amount >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_item_modifiers');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('customers');
    }
};
