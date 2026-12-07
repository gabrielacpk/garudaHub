<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')
                ->constrained('projects')
                ->cascadeOnDelete();
            $table->foreignId('developer_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('harga');
            $table->unsignedInteger('durasi');
            $table->text('proposal');
            $table->boolean('is_winner')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['project_id', 'developer_id'], 'uq_bids_project_developer');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bids');
    }
};
