<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trees', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('tree_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tree_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role')->default('viewer'); // owner | editor | viewer
            $table->timestamps();
            $table->unique(['tree_id', 'user_id']);
        });

        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tree_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('gender')->default('other'); // female | male | other
            $table->date('birth_date')->nullable();
            $table->date('death_date')->nullable();
            $table->boolean('is_living')->default(true);
            $table->string('photo_path')->nullable();
            $table->string('location')->nullable();
            $table->string('occupation')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('tree_id');
        });

        Schema::create('unions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tree_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('married'); // married | partnered | divorced | widowed
            $table->date('marriage_date')->nullable();
            $table->timestamps();
            $table->index('tree_id');
        });

        Schema::create('union_partners', function (Blueprint $table) {
            $table->foreignId('union_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position')->default(0);
            $table->primary(['union_id', 'member_id']);
        });

        Schema::create('union_children', function (Blueprint $table) {
            $table->foreignId('union_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->primary(['union_id', 'member_id']);
            $table->unique('member_id'); // a member belongs to one parent union
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('union_children');
        Schema::dropIfExists('union_partners');
        Schema::dropIfExists('unions');
        Schema::dropIfExists('members');
        Schema::dropIfExists('tree_user');
        Schema::dropIfExists('trees');
    }
};
