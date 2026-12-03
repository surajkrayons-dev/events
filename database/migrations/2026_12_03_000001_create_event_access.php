<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_access', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'event_id']);
        });

        // Existing company accounts keep access to their existing events.
        $events = DB::table('events')->select('id', 'company_id')->get();
        foreach ($events as $event) {
            $userIds = DB::table('users')
                ->where('company_id', $event->company_id)
                ->whereIn('role', ['sub_admin', 'staff'])
                ->pluck('id');

            foreach ($userIds as $userId) {
                DB::table('event_access')->insert(['user_id' => $userId, 'event_id' => $event->id]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('event_access');
    }
};
