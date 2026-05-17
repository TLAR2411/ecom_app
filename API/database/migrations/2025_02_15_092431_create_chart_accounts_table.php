<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('chart_accounts', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->unsignedMediumInteger('code')->unique();

            $table->string('name_kh');
            $table->string('name_en');

            $table->unsignedTinyInteger('account_type_id');
            $table->foreign('account_type_id')
                ->references('id')
                ->on('account_types')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->unsignedMediumInteger('group')->nullable();
            $table->unsignedMediumInteger('sub_group')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chart_accounts');
    }
};
