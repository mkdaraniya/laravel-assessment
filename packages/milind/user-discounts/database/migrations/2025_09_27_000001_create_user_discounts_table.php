<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserDiscountsTable extends Migration
{
    public function up()
    {
        Schema::create('user_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discount_id')->constrained('discounts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('usage_cap')->nullable()->comment('Per-user cap');
            $table->unsignedInteger('usage_count')->default(0)->comment('Times used by the user');
            $table->boolean('revoked')->default(false);
            $table->timestamps();

            $table->unique(['discount_id', 'user_id'], 'user_discount_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('user_discounts');
    }
}
