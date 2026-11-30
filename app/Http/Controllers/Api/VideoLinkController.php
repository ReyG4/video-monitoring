<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVideoLinkRequest;
use App\Http\Resources\VideoLinkResource;
use App\Models\Project;
use App\Models\VideoLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class VideoLinkController extends Controller
{
    public function index(Project $project): AnonymousResourceCollection
    {
        Gate::authorize('view', $project);

        $links = $project->videoLinks()->with('creator')->orderBy('version')->get();

        return VideoLinkResource::collection($links);
    }

    public function store(StoreVideoLinkRequest $request, Project $project): JsonResponse
    {
        Gate::authorize('update', $project);

        $link = new VideoLink($request->validated());
        $link->project_id = $project->id;
        $link->created_by = $request->user()->id;
        $link->version = ($project->videoLinks()->withTrashed()->max('version') ?? 0) + 1;
        $link->save();

        return (new VideoLinkResource($link->load('creator')))
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(VideoLink $videoLink): Response
    {
        Gate::authorize('update', $videoLink->project);

        $videoLink->delete();

        return response()->noContent();
    }
}