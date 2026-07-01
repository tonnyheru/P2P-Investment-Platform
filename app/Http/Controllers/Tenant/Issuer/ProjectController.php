<?php

namespace App\Http\Controllers\Tenant\Issuer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Models\Tenant\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            Project::where('issuer_id', $request->user()->id)->latest()->paginate(20)
        );
    }

    public function store(StoreProjectRequest $request)
    {
        $project = Project::create([
            'issuer_id'          => $request->user()->id,
            'title'              => $request->input('title'),
            'description'        => $request->input('description'),
            'funding_target'     => $request->input('funding_target'),
            'lock_period_months' => $request->input('lock_period_months'),
            'status'             => 'submitted',
            'currency_code'      => tenant('currency_code'), // dari tenant aktif
            'gross_return_rate'  => 0,
            'investor_return_rate' => 0,
            'platform_margin'    => 0,
        ]);

        return response()->json([
            'message' => 'Project submitted for review.',
            'project' => $project,
        ], 201);
    }

    public function show(Request $request, string $id)
    {
        return response()->json(
            Project::where('issuer_id', $request->user()->id)->findOrFail($id)
        );
    }

    public function update(StoreProjectRequest $request, string $id)
    {
        $project = Project::where('issuer_id', $request->user()->id)->findOrFail($id);

        if ($project->status !== 'submitted') {
            return response()->json(['message' => 'Only submitted projects can be edited.'], 422);
        }

        $project->update($request->only(['title', 'description', 'funding_target', 'lock_period_months']));

        return response()->json(['message' => 'Project updated.', 'project' => $project]);
    }
}