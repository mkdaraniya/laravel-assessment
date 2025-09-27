<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDiscountsTable extends Migration
{
    public function up()
    {
        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('type')->comment('Discount type (fixed or percentage)');
            $table->decimal('value', 10, 4)->comment('Fixed amount or percentage (e.g. 10.5)');
            $table->boolean('active')->default(true);
            $table->dateTime('expires_at')->nullable();
            $table->unsignedInteger('global_usage_cap')->nullable()->comment('Optional global cap');
            $table->unsignedInteger('global_usage')->default(0);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('discounts');
    }
}
