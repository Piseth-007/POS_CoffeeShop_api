<?php

use App\Enums\ShiftStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestampTz('opened_at')->useCurrent();
            $table->timestampTz('closed_at')->nullable();
            $table->decimal('opening_cash', 12, 2)->default(0.00);
            $table->decimal('expected_cash', 12, 2)->nullable();
            $table->decimal('actual_cash', 12, 2)->nullable();
            $table->decimal('cash_difference', 12, 2)->nullable();
            $table->string('status', 20)->default(ShiftStatus::Open->value);
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->index(['status', 'opened_at'], 'idx_shifts_status_opened_at');
        });

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->decimal('amount', 12, 2);
            $table->string('reason', 255);
            $table->timestampTz('created_at')->useCurrent();

            $table->index('shift_id', 'idx_cash_movements_shift_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE shifts ADD CONSTRAINT chk_shifts_opening_cash CHECK (opening_cash >= 0)');
            DB::statement('ALTER TABLE shifts ADD CONSTRAINT chk_shifts_actual_cash CHECK (actual_cash IS NULL OR actual_cash >= 0)');
            DB::statement("ALTER TABLE shifts ADD CONSTRAINT chk_shifts_closed_fields CHECK ((status = 'open' AND closed_at IS NULL) OR (status = 'closed' AND closed_at IS NOT NULL))");
            DB::statement("CREATE UNIQUE INDEX uq_shifts_one_open_per_user ON shifts (user_id) WHERE status = 'open'");
            DB::statement('ALTER TABLE cash_movements ADD CONSTRAINT chk_cash_movements_amount CHECK (amount > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('shifts');
    }
};
