<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->rename('kantib', 'kamtib');
    }

    public function down(): void
    {
        $this->rename('kamtib', 'kantib');
    }

    private function rename(string $from, string $to): void
    {
        // Longgarkan dulu ke string agar nilai lama bisa diganti, lalu kunci lagi sebagai enum.
        Schema::table('users', fn (Blueprint $table) => $table->string('role')->change());
        DB::table('users')->where('role', $from)->update(['role' => $to]);
        Schema::table('users', fn (Blueprint $table) => $table->enum('role', ['pusat', 'diniyah', 'pengajian', $to])->change());
    }
};
