<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Report;
use Illuminate\Support\Facades\DB;

class ReportSeeder extends Seeder
{
    public function run(): void
    {
        $sampleReports = [
            [
                'title' => 'Đối tượng truy nã giết người',
                'description' => 'Cảnh báo đối tượng Nguyễn Văn A, tuổi 35, cao 1.7m, đang bị truy nã về tội giết người. Có thể xuất hiện tại khu vực này.',
                'type' => 'truy_na',
                'lat' => 10.7769,
                'lng' => 106.7009,
                'address' => '123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP.HCM',
                'province' => 'Hồ Chí Minh',
                'district' => 'Quận 1',
                'ward' => 'Phường Bến Nghé',
                'street' => 'Nguyễn Huệ',
                'source' => 'user',
                'status' => 1,
                'reported_at' => now()->subDays(2),
            ],
            [
                'title' => 'Nghi phạm cướp giật',
                'description' => 'Nhóm đối tượng cướp giật túi xách tại chợ Bến Thành. Cần cảnh báo người dân.',
                'type' => 'nghi_pham',
                'lat' => 10.7720,
                'lng' => 106.6983,
                'address' => 'Chợ Bến Thành, Phường Phạm Ngũ Lão, Quận 1, TP.HCM',
                'province' => 'Hồ Chí Minh',
                'district' => 'Quận 1',
                'ward' => 'Phường Phạm Ngũ Lão',
                'street' => 'Lê Lợi',
                'source' => 'user',
                'status' => 0,
                'reported_at' => now()->subDays(1),
            ],
            [
                'title' => 'Tội phạm trốn chạy',
                'description' => 'Đối tượng Trần Văn B đang trốn chạy sau vụ cướp ngân hàng. Có thể ẩn náu tại khu vực này.',
                'type' => 'tron_chay',
                'lat' => 10.7870,
                'lng' => 106.7040,
                'address' => '456 Lê Lợi, Phường Bến Nghé, Quận 1, TP.HCM',
                'province' => 'Hồ Chí Minh',
                'district' => 'Quận 1',
                'ward' => 'Phường Bến Nghé',
                'street' => 'Lê Lợi',
                'source' => 'user',
                'status' => 1,
                'reported_at' => now()->subHours(6),
            ],
            [
                'title' => 'Hoạt động đáng ngờ',
                'description' => 'Có nhóm người lạ mặt hoạt động đáng ngờ tại khu vực ATM. Cần cảnh báo.',
                'type' => 'dang_ngo',
                'lat' => 10.7600,
                'lng' => 106.6800,
                'address' => '789 Điện Biên Phủ, Phường 25, Quận Bình Thạnh, TP.HCM',
                'province' => 'Hồ Chí Minh',
                'district' => 'Quận Bình Thạnh',
                'ward' => 'Phường 25',
                'street' => 'Điện Biên Phủ',
                'source' => 'user',
                'status' => 0,
                'reported_at' => now()->subHours(3),
            ],
            [
                'title' => 'Cảnh báo an ninh',
                'description' => 'Mối đe dọa an ninh tại khu vực trường học. Cần tăng cường cảnh sát.',
                'type' => 'de_doa',
                'lat' => 10.8000,
                'lng' => 106.7200,
                'address' => '321 Võ Văn Tần, Phường 5, Quận 3, TP.HCM',
                'province' => 'Hồ Chí Minh',
                'district' => 'Quận 3',
                'ward' => 'Phường 5',
                'street' => 'Võ Văn Tần',
                'source' => 'user',
                'status' => 1,
                'reported_at' => now()->subHours(12),
            ],
        ];

        // Get first user to assign to reports
        $user = \App\Models\User::first();
        
        foreach ($sampleReports as $reportData) {
            $report = new Report($reportData);
            $report->user_id = $user->id;
            
            // Create PostGIS geometry point
            if (!empty($reportData['lat']) && !empty($reportData['lng'])) {
                $point = DB::raw("ST_SetSRID(ST_MakePoint(" . $reportData['lng'] . ", " . $reportData['lat'] . "), 4326)");
                $report->geom = $point;
            }
            
            $report->save();
        }
    }
}
