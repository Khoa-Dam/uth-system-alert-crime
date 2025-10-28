<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $perPage = (int) $request->query('perPage', 20);
        $query = Report::query();

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }
        if ($area = $request->query('area_code')) {
            $query->where('area_code', $area);
        }
        if (!is_null($status = $request->query('status'))) {
            $status = (int) $status;
            if (in_array($status, [0, 1, 2, 3, 4])) {
                $query->where('status', $status);
            }
        }

        return $query->latest()->paginate($perPage);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['nullable', 'string', 'in:truy_na,nghi_pham,tron_chay,dang_ngo,de_doa,giet_nguoi,bat_coc,cuop_giat,trom_cap'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string', 'max:255'],
            'area_code' => ['nullable', 'string', 'max:50'],
            'province' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'ward' => ['nullable', 'string', 'max:100'],
            'street' => ['nullable', 'string', 'max:255'],
            'attachments' => ['nullable', 'array'],
            'reported_at' => ['nullable', 'date'],
        ]);

        $report = new Report($validated);
        $report->user_id = $request->user()->id;
        $report->source = 'user';
        $report->status = 0;

        // Create geometry if lat/lng provided
        if (!empty($validated['lat']) && !empty($validated['lng'])) {
            $point = DB::raw("ST_SetSRID(ST_MakePoint(" . (float)$validated['lng'] . ", " . (float)$validated['lat'] . "), 4326)");
            $report->geom = $point;
        }

        $report->save();

        return response()->json($report, 201);
    }

    public function nearby(Request $request)
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'integer', 'min:1'],
        ]);

        $radius = (int)($validated['radius'] ?? 1000); // meters
        $lat = (float)$validated['lat'];
        $lng = (float)$validated['lng'];

        $point = DB::raw("ST_SetSRID(ST_MakePoint($lng, $lat), 4326)::geography");

        $rows = Report::select('*')
            ->whereNotNull('geom')
            ->whereRaw("ST_DWithin(geom::geography, ST_SetSRID(ST_MakePoint($lng, $lat), 4326)::geography, ?)", [$radius])
            ->orderByRaw("ST_Distance(geom::geography, ST_SetSRID(ST_MakePoint($lng, $lat), 4326)::geography) ASC")
            ->limit(200)
            ->get();

        return response()->json($rows);
    }

    public function counts(Request $request)
    {
        $byStatus = Report::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $total = Report::count();

        return response()->json([
            'total' => $total,
            'byStatus' => $byStatus,
        ]);
    }

    public function searchByAddress(Request $request)
    {
        $validated = $request->validate([
            'address' => ['required', 'string', 'max:255'],
            'radius' => ['nullable', 'integer', 'min:100', 'max:10000'], // 100m - 10km
            'type' => ['nullable', 'string', 'in:truy_na,nghi_pham,tron_chay,dang_ngo,de_doa,giet_nguoi,bat_coc,cuop_giat,trom_cap'],
            'status' => ['nullable', 'integer', 'in:0,1,2,3,4'],
        ]);

        $radius = $validated['radius'] ?? 1000; // Mặc định 1km
        $address = $validated['address'];

        // Tìm kiếm theo địa chỉ text (province, district, ward, street)
        $query = Report::where(function($q) use ($address) {
            $q->where('province', 'ILIKE', "%{$address}%")
              ->orWhere('district', 'ILIKE', "%{$address}%")
              ->orWhere('ward', 'ILIKE', "%{$address}%")
              ->orWhere('street', 'ILIKE', "%{$address}%")
              ->orWhere('address', 'ILIKE', "%{$address}%");
        });

        if (!empty($validated['type'])) {
            $query->where('type', $validated['type']);
        }

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $reports = $query->with('user:id,name')
            ->select('id', 'title', 'type', 'status', 'lat', 'lng', 'address', 'province', 'district', 'ward', 'reported_at', 'user_id')
            ->orderBy('reported_at', 'desc')
            ->limit(100)
            ->get();

        // Nhóm theo khu vực để hiển thị dễ đọc
        $groupedReports = $reports->groupBy('district');

        return response()->json([
            'search_address' => $address,
            'total_count' => $reports->count(),
            'grouped_by_district' => $groupedReports->map(function($districtReports) {
                return [
                    'district' => $districtReports->first()->district,
                    'count' => $districtReports->count(),
                    'reports' => $districtReports->map(function($report) {
                        return [
                            'id' => $report->id,
                            'title' => $report->title,
                            'type' => $report->type,
                            'status' => $report->status,
                            'address' => $report->address,
                            'reported_at' => $report->reported_at,
                            'user' => $report->user
                        ];
                    })
                ];
            })
        ]);
    }

    public function getReportsInBounds(Request $request)
    {
        $validated = $request->validate([
            'north' => ['required', 'numeric', 'between:-90,90'],
            'south' => ['required', 'numeric', 'between:-90,90'],
            'east' => ['required', 'numeric', 'between:-180,180'],
            'west' => ['required', 'numeric', 'between:-180,180'],
            'type' => ['nullable', 'string', 'in:truy_na,nghi_pham,tron_chay,dang_ngo,de_doa,giet_nguoi,bat_coc,cuop_giat,trom_cap'],
            'status' => ['nullable', 'integer', 'in:0,1,2,3,4'],
        ]);

        $query = Report::whereNotNull('geom');

        // Filter by bounding box using PostGIS
        $query->whereRaw("ST_Within(geom, ST_MakeEnvelope(?, ?, ?, ?, 4326))", [
            $validated['west'], $validated['south'], 
            $validated['east'], $validated['north']
        ]);

        if (!empty($validated['type'])) {
            $query->where('type', $validated['type']);
        }

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $reports = $query->with('user:id,name')
            ->select('id', 'title', 'type', 'status', 'lat', 'lng', 'address', 'district', 'reported_at', 'user_id')
            ->orderBy('reported_at', 'desc')
            ->limit(50) // Giới hạn để tránh quá tải
            ->get();

        return response()->json([
            'count' => $reports->count(),
            'reports' => $reports
        ]);
    }

    public function areaStats(Request $request)
    {
        $level = $request->query('level', 'district'); // province, district, ward
        
        $field = match($level) {
            'province' => 'province',
            'district' => 'district', 
            'ward' => 'ward',
            default => 'district'
        };

        $rows = Report::selectRaw("$field, COUNT(*) as count")
            ->whereNotNull($field)
            ->groupBy($field)
            ->orderByDesc('count')
            ->get();

        return response()->json($rows);
    }
}


