<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant\AgentCommissionRate;
use App\Models\Tenant\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index()
    {
        return response()->json(Project::latest()->paginate(20));
    }

    public function show(string $id)
    {
        return response()->json(Project::findOrFail($id));
    }

    /**
     * Admin edit return values (hanya saat status submitted)
     */
    public function update(Request $request, string $id)
    {
        $project = Project::findOrFail($id);

        if ($project->status !== 'submitted') {
            return response()->json(['message' => 'Only submitted projects can be edited.'], 422);
        }

        $data = $request->validate([
            'gross_return_rate'    => ['sometimes', 'numeric', 'min:0', 'max:1'],
            'investor_return_rate' => ['sometimes', 'numeric', 'min:0', 'max:1'],
            'lock_period_months'   => ['sometimes', 'integer', 'min:1'],
            'funding_target'       => ['sometimes', 'numeric', 'min:1'],
        ]);

        $project->fill($data);

        // Hitung ulang platform_margin
        if (isset($data['gross_return_rate']) || isset($data['investor_return_rate'])) {
            $project->platform_margin = $project->calculatePlatformMargin();
        }

        $project->save();

        return response()->json(['message' => 'Project updated.', 'project' => $project]);
    }

    /**
     * Publish project — cek semua validasi dulu
     */
    public function publish(Request $request, string $id)
    {
        $project = Project::findOrFail($id);

        if ($project->status !== 'submitted') {
            return response()->json(['message' => 'Only submitted projects can be published.'], 422);
        }

        // Validasi 1: investor_return_rate <= 50% gross_return_rate
        if (! $project->isReturnRateValid()) {
            return response()->json([
                'message' => 'investor_return_rate must not exceed 50% of gross_return_rate.',
            ], 422);
        }

        // Validasi 2: total komisi tidak melebihi platform_margin
        $commissionFit = $this->validateCommissionFit($project);
        if (! $commissionFit['valid']) {
            return response()->json([
                'message'          => 'Total commissions exceed platform margin. Cannot publish.',
                'platform_margin'  => $project->platform_margin,
                'total_commission' => $commissionFit['total'],
            ], 422);
        }

        $project->update([
            'status'       => 'published',
            'published_by' => $request->user()->id,
            'published_at' => now(),
        ]);

        return response()->json(['message' => 'Project published successfully.', 'project' => $project]);
    }

    public function reject(Request $request, string $id)
    {
        $project = Project::findOrFail($id);
        $project->update(['status' => 'rejected']);

        return response()->json(['message' => 'Project rejected.']);
    }

    /**
     * Cek apakah estimasi total komisi masih dalam platform_margin
     */
    private function validateCommissionFit(Project $project): array
    {
        $rates = AgentCommissionRate::all()->keyBy('tier');

        // Ambil rate tertinggi (gold) sebagai worst case
        $maxDirect   = $rates->get('gold')?->direct_rate   ?? 0.06;
        $maxOverride = $rates->get('gold')?->override_rate  ?? 0.007;
        $referralRate = config('platform.referral_commission_rate', 0.01);

        // Estimasi: direct + override + referral (asumsi 30% investor punya referral)
        $estimated = bcadd(
            bcadd((string) $maxDirect, (string) $maxOverride, 8),
            bcmul((string) $referralRate, '0.3', 8),
            8
        );

        return [
            'valid' => bccomp($estimated, (string) $project->platform_margin, 8) <= 0,
            'total' => $estimated,
        ];
    }
}