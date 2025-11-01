<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // ensure PostGIS extension (safe even if exists)
        DB::statement('CREATE EXTENSION IF NOT EXISTS postgis;');

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('type')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('address')->nullable();
            $table->string('area_code')->nullable();
            $table->string('province')->nullable(); // Tỉnh/Thành phố
            $table->string('district')->nullable(); // Quận/Huyện  
            $table->string('ward')->nullable(); // Phường/Xã
            $table->string('street')->nullable(); // Tên đường
            $table->string('source')->default('user');
            $table->json('attachments')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->tinyInteger('severity')->default(1); // Mức độ: 1: thấp, 2: trung bình, 3: cao, 4: rất cao
            $table->timestamp('reported_at')->nullable(); // Thời gian xảy ra sự việc
            $table->timestamps();
        });

        // Add PostGIS geometry column using raw SQL
        DB::statement("ALTER TABLE reports ADD COLUMN geom geometry(POINT, 4326)");

        // Add constraints for type, status and severity
        DB::statement("ALTER TABLE reports ADD CONSTRAINT reports_type_check CHECK (type IN ('truy_na', 'nghi_pham', 'tron_chay', 'dang_ngo', 'de_doa', 'giet_nguoi', 'bat_coc', 'cuop_giat', 'trom_cap'))");
        // status: 0: chưa xử lý, 1: đang xử lý, 2: đã xử lý, 3: đã xác nhận, 4: đã xác nhận và đã xử lý
        DB::statement("ALTER TABLE reports ADD CONSTRAINT reports_status_check CHECK (status IN (0, 1, 2, 3, 4))");
        // severity: 1: thấp, 2: trung bình, 3: cao, 4: rất cao
        DB::statement("ALTER TABLE reports ADD CONSTRAINT reports_severity_check CHECK (severity IN (1, 2, 3, 4))");

        // create GIST index on geom (needs raw)
        DB::statement('CREATE INDEX reports_geom_gist ON reports USING GIST (ST_SetSRID(geom::geometry, 4326));');
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
