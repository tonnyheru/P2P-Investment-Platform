<?php

namespace App\Http\Controllers\Tenant\Investor;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Project;

class ProjectController extends Controller
{
    // Public — tidak perlu auth
    public function publicIndex()
    {
        return response()->json(
            Project::where('status', 'published')->latest('published_at')->paginate(20)
        );
    }

    public function publicShow(string $id)
    {
        return response()->json(
            Project::where('status', 'published')->findOrFail($id)
        );
    }

    // Auth — sama tapi bisa tambah info investasi user
    public function index()
    {
        return $this->publicIndex();
    }

    public function show(string $id)
    {
        return $this->publicShow($id);
    }
}