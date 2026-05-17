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
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->string('code');

            $table->unsignedSmallInteger('branch_id');
            $table->foreign('branch_id')
                ->references('id')
                ->on('branches')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->unsignedTinyInteger('currency_id')->default(1);
            $table->foreign('currency_id')
                ->references('id')
                ->on('currencies')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->unsignedMediumInteger('account_code');
            $table->foreign('account_code')
                ->references('code')
                ->on('chart_accounts')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->unsignedTinyInteger('account_type_id');
            $table->foreign('account_type_id')
                ->references('id')
                ->on('account_types')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->decimal('debit', 16, 2)->unsigned()->default(0);
            $table->decimal('credit', 16, 2)->unsigned()->default(0);
            $table->decimal('balance', 18, 2)->default(0);
            $table->string('description', 1000)->nullable();
            $table->date('journal_date');
            $table->tinyInteger('journal_type')->default(2);
            $table->boolean('is_auto')->default(false);
            $table->string('reference')->nullable();

//            $table->unsignedSmallInteger('accountant_id')->nullable();
            $table->unsignedSmallInteger('person_id')->nullable();
            $table->unsignedSmallInteger('client_id')->nullable();
//            $table->unsignedSmallInteger('customer_id')->nullable();
//            $table->unsignedSmallInteger('supplier_id')->nullable();
//            $table->unsignedSmallInteger('project_id')->nullable();

            $table->unsignedSmallInteger('class_id')->nullable();
            $table->unsignedSmallInteger('sub_class_id')->nullable();


            $table->unsignedMediumInteger('created_by')->nullable();
            $table->unsignedMediumInteger('updated_by')->nullable();
            $table->unsignedMediumInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('code');
            $table->index('branch_id');
            $table->index('currency_id');
            $table->index('account_code');
            $table->index('account_type_id');
            $table->index('journal_date');
            $table->index('journal_type');

            $table->index([
                'branch_id',
                'currency_id',
                'journal_date'
            ], 'journal_filter_branch_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};
