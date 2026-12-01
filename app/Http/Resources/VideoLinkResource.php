<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VideoLinkResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'title' => $this->title,
            'platform' => $this->platform->value,
            'platform_label' => $this->platform->label(),
            'url' => $this->url,
            'version' => $this->version,
            'created_by' => $this->creator?->name,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}