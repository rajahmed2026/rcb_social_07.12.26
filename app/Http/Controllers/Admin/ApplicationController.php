<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlayerApplication;
use App\Support\XlsxWriter;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        $limit = in_array((int) $request->query('limit'), [10, 25, 50, 100], true)
            ? (int) $request->query('limit')
            : 10;

        return view('backend.applications.index', [
            'applications' => $this->filteredQuery($request)
                ->with($this->relations())
                ->paginate($limit)
                ->appends($request->query()),
            'filterSearch' => trim((string) $request->query('search')),
            'filterRole' => trim((string) $request->query('role')),
            'filterLimit' => $limit,
            'roles' => $this->roles(),
        ]);
    }

    public function export(Request $request)
    {
        $applications = $this->filteredQuery($request)->with($this->relations())->get();

        $rows = $applications->map(fn ($application) => [
            $application->id,
            $application->name,
            $application->phone,
            $application->email,
            $application->dob?->format('d M Y'),
            $application->age,
            $application->preferred_role,
            $application->jersey_size,
            $application->present_village,
            $application->presentDistrict?->name,
            $application->presentThana?->name,
            $application->present_post_office,
            $application->permanent_village,
            $application->permanentDistrict?->name,
            $application->permanentThana?->name,
            $application->permanent_post_office,
            $application->nationality,
            $application->religion,
            $application->blood_group,
            $application->height,
            $application->facebook_id,
            $application->message,
            $application->created_at?->format('d M Y, h:i A'),
        ])->all();

        return XlsxWriter::download(
            'player-registrations-' . now()->format('Ymd-His') . '.xlsx',
            ['ID', 'Name', 'Phone', 'Email', 'Date of Birth', 'Age', 'Preferred Role', 'Jersey Size', 'Present Village', 'Present District', 'Present Thana', 'Present Post Office', 'Permanent Village', 'Permanent District', 'Permanent Thana', 'Permanent Post Office', 'Nationality', 'Religion', 'Blood Group', 'Height', 'Facebook ID', 'Message', 'Registered At'],
            $rows,
            'Registrations'
        );
    }

    public function destroy(PlayerApplication $application)
    {
        $application->delete();

        return redirect()->route('admin.applications.index')->with('success', __('site.admin.deleted'));
    }

    private function relations(): array
    {
        return ['presentDistrict', 'presentThana', 'permanentDistrict', 'permanentThana'];
    }

    private function filteredQuery(Request $request)
    {
        $query = PlayerApplication::query()->orderByDesc('created_at')->orderByDesc('id');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role = trim((string) $request->query('role'))) {
            $query->where('preferred_role', $role);
        }

        return $query;
    }

    private function roles(): array
    {
        $saved = PlayerApplication::query()
            ->whereNotNull('preferred_role')
            ->where('preferred_role', '!=', '')
            ->distinct()
            ->orderBy('preferred_role')
            ->pluck('preferred_role')
            ->all();

        return array_values(array_unique(array_merge(['Batsman', 'Bowler', 'All-rounder', 'Wicketkeeper'], $saved)));
    }
}
